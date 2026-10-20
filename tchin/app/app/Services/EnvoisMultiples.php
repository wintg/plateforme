<?php

namespace App\Services;

use App\Jobs\AvancerLot;
use App\Models\CountryBalance;
use App\Models\EnvoiMultiple;
use App\Models\RetraitArgent;
use App\Models\RetraitCrypto;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\Avis;
use App\Support\NumerosMobile;
use App\Support\Sceau;
use App\Support\Tarifs;
use App\Support\Bsc;
use App\Support\Tron;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Le multi-envoi (27 sept. 2026, comptes Business) : payer plusieurs personnes
 * en une fois, en Mobile Money ou en crypto — TRON au départ, USDT, BNB et SOL depuis
 * le 2 oct. 2026 (mêmes règles que leur retrait : RetraitsChaines, devis du réseau).
 *
 *  - Comme un retrait : chaque ligne DÉBITE le montant saisi et les frais sont
 *    PRIS DEDANS ; le destinataire reçoit le reste (Mobile Money : taux du réseau
 *    qui reçoit ou frais personnalisés ; TRON : taux de retrait, au moins 0,5 TRX,
 *    et 1,1 TRX pour une adresse jamais activée). Seul le dépôt ajoute ses frais.
 *  - Argent : les soldes UEMOA sont mis en commun (le Cameroun, en FCFA CEMAC,
 *    reste à part). Chaque ligne prend d'abord sur le solde du pays du numéro ; ce
 *    qui manque vient des autres soldes, les plus gros d'abord, par de VRAIS
 *    transferts entre soldes (27 sept. 2026) : au relevé du marchand (« Transfert
 *    Bénin → Togo », tarif de l'admin Tarifs::transfertSoldes, pris dans le
 *    montant) ET chez PayDunya, de compte à compte, avant les versements
 *    (tresorerie()) — chaque compte PayDunya garde ce que les marchands y ont.
 *  - Tout est débité d'un coup (atomique), puis chaque ligne part À SON TOUR,
 *    dans l'ordre (job AvancerLot, rattrapé par envois:avancer) : une ligne = un
 *    RetraitArgent ou un RetraitCrypto, avec les mêmes garanties (jeton noté
 *    avant, règle PayDunya, txID noté avant diffusion, remboursement seulement
 *    si rien n'est parti).
 *  - Pendant le lot, pas d'avis ligne par ligne : un seul à la fin (combien ont
 *    réussi). Une ligne restée chez l'opérateur après la fin prévient seule.
 */
class EnvoisMultiples
{
    public const MAX_LIGNES = 50;

    // ------------------------------------------------------------------ TRON

    /**
     * Le plan d'un multi-envoi TRON, sans rien débiter (le résumé l'affiche, la
     * demande s'en sert) : chaque ligne débite le montant saisi ; frais et
     * activation sont pris dedans, l'adresse reçoit le reste.
     */
    public static function planCrypto(User $u, array $lignes, string $devise = 'TRX'): array
    {
        if ($devise !== 'TRX') {
            return self::planChaine($u, $lignes, $devise);
        }
        $vues = [];
        $prep = [];
        foreach (array_values($lignes) as $i => $l) {
            $n = $i + 1;
            $adresse = trim((string) ($l['adresse'] ?? ''));
            $montant = round((float) ($l['montant'] ?? 0), 6);
            if (! Tron::adresseValide($adresse)) {
                throw new \DomainException("Ligne $n : adresse TRON invalide.");
            }
            if (RetraitsCrypto::adresseInterne($adresse)) {
                throw new \DomainException("Ligne $n : cette adresse appartient à Tchin.");
            }
            if (isset($vues[$adresse])) {
                throw new \DomainException("Ligne $n : adresse déjà dans la liste (ligne {$vues[$adresse]}).");
            }
            $vues[$adresse] = $n;
            if ($montant < RetraitsCrypto::MINIMUM || $montant > 1_000_000) {
                throw new \DomainException("Ligne $n : au moins ".RetraitsCrypto::MINIMUM.' TRX.');
            }
            $activee = Cache::get('tron_active_'.$adresse);
            if ($activee === null) {
                $activee = Tron::compteActive($adresse);
                if ($activee === null) {
                    throw new \DomainException('Le réseau TRON ne répond pas. Réessayez dans un instant.');
                }
                Cache::put('tron_active_'.$adresse, $activee, $activee ? now()->addDay() : now()->addSeconds(30));
            }
            [$frais, $activation, $envoye] = RetraitsCrypto::calcul($u, $montant, $activee);
            if ($envoye < RetraitsCrypto::RECU_MINIMUM) {
                throw new \DomainException("Ligne $n : après les frais".($activation > 0 ? ' et l’activation de l’adresse' : '')
                    .', elle recevrait moins de '.RetraitsCrypto::RECU_MINIMUM.' TRX : augmentez le montant.');
            }
            $prep[] = ['adresse' => $adresse, 'montant' => $montant, 'frais' => $frais, 'activation' => $activation, 'envoye' => $envoye];
        }

        return [
            'lignes' => $prep,
            'total'  => round(array_sum(array_column($prep, 'montant')), 6),
            'recu'   => round(array_sum(array_column($prep, 'envoye')), 6),
            'frais'  => round(array_sum(array_column($prep, 'frais')) + array_sum(array_column($prep, 'activation')), 6),
        ];
    }

    public static function demanderCrypto(User $u, array $lignes, string $cle, string $devise = 'TRX', ?float $recuVu = null): EnvoiMultiple
    {
        if ($deja = EnvoiMultiple::where('user_id', $u->id)->where('cle', $cle)->first()) {
            return $deja;
        }
        if ($devise !== 'TRX') {
            return self::demanderChaine($u, $lignes, $cle, $devise, $recuVu);
        }
        self::bases($u, $lignes);
        if (! RetraitsCrypto::actif()) {
            throw new \DomainException('Les envois en TRON sont momentanément fermés.');
        }
        $taux = RetraitsCrypto::tauxFrais($u);
        $plan = self::planCrypto($u, $lignes);
        $prep = $plan['lignes'];
        $total = $plan['total'];

        if (! Sceau::compteSain($u->id) || ! RetraitsCrypto::soldeSain($u->fresh())) {
            throw new \DomainException(RetraitsCrypto::MESSAGE_SECURITE);
        }
        if ((float) $u->fresh()->solde_trx < $total) {
            throw new \DomainException('Solde TRON insuffisant : il faut '.self::nb($total).' TRX.');
        }
        if ((float) $u->fresh()->solde_trx - DepotsCrypto::enConfirmation($u->id) < $total) {
            throw new \DomainException(DepotsCrypto::MESSAGE_CONFIRMATION); // crédit rapide pas encore solidifié
        }
        // Le même plafond que les retraits crypto : en F CFA, toutes cryptos, par 24 heures.
        RetraitsChaines::verifierPlafond($u, (int) round($total * (float) (Taux::xofParTrx() ?? 0)));
        // Tchin doit pouvoir tout payer (principal + dépôts pas encore renvoyés), en comptant ce qui attend déjà.
        $dispo = RetraitsCrypto::liquidite();
        if ($dispo === null) {
            throw new \DomainException('Le réseau TRON ne répond pas. Réessayez dans un instant.');
        }
        $engage = (float) RetraitCrypto::where('devise', 'TRX')->where('statut', 'attente')->sum(DB::raw('envoye + activation'));
        $besoin = (int) round((array_sum(array_column($prep, 'envoye')) + array_sum(array_column($prep, 'activation')) + $engage) * Tron::SUN)
            + RetraitsCrypto::MARGE_SUN * count($prep);
        if ($dispo < $besoin) {
            self::alerte('⚠️ Multi-envoi TRON refusé : le portefeuille principal a '.self::nb($dispo / Tron::SUN).' TRX, il en faut '
                .self::nb($besoin / Tron::SUN).' (compte #'.$u->id.', '.count($prep).' adresses). Adresse : '.RetraitsCrypto::adresse());
            throw new \DomainException('Les envois en TRON sont momentanément indisponibles : notre portefeuille est en cours de réapprovisionnement. Réessayez dans quelques minutes.');
        }

        try {
            $lot = DB::transaction(function () use ($u, $prep, $plan, $total, $cle, $taux) {
                $pris = User::whereKey($u->id)->where('solde_trx', '>=', $total)->decrement('solde_trx', $total);
                if (! $pris) {
                    throw new \DomainException('Solde TRON insuffisant.');
                }
                $lot = EnvoiMultiple::create([
                    'jeton' => (string) Str::uuid(), 'user_id' => $u->id, 'genre' => 'crypto', 'cle' => $cle, 'nb' => count($prep),
                    'total_recu' => $plan['recu'], 'total_frais' => $plan['frais'], 'total_debite' => $total, 'statut' => 'en_cours',
                ]);
                $xof = (float) (Taux::xofParTrx() ?? 0);
                foreach ($prep as $i => $p) {
                    $jeton = (string) Str::uuid();
                    // Au relevé sans avis : un seul avis pour tout le lot, à la fin.
                    $tx = Transaction::withoutEvents(fn () => Transaction::create([
                        'user_id' => $u->id, 'type' => 'payout', 'country' => $u->country, 'method' => 'crypto-tron',
                        'method_name' => 'TRON', 'amount' => (int) round($p['montant'] * $xof),
                        'fee' => (int) round(($p['frais'] + $p['activation']) * $xof), 'net' => (int) round($p['envoye'] * $xof),
                        'status' => 'pending', 'env' => 'live', 'provider_token' => 'tronout_'.$jeton, 'credited' => true,
                        'source' => 'crypto', 'crypto_montant' => $p['montant'], 'crypto_devise' => 'TRX',
                    ]));
                    Sceau::sceller($tx->id);
                    RetraitCrypto::create([
                        'jeton' => $jeton, 'user_id' => $u->id, 'transaction_id' => $tx->id, 'cle' => 'lot'.$lot->id.'-'.($i + 1),
                        'adresse' => $p['adresse'], 'montant' => $p['montant'], 'taux_frais' => $taux, 'frais' => $p['frais'],
                        'activation' => $p['activation'], 'envoye' => $p['envoye'], 'statut' => 'attente',
                        'lot_id' => $lot->id, 'ordre' => $i + 1,
                    ]);
                }

                return $lot;
            });
        } catch (UniqueConstraintViolationException) {
            return EnvoiMultiple::where('user_id', $u->id)->where('cle', $cle)->firstOrFail();
        }

        self::alerte('💸 Multi-envoi TRON #'.$lot->id.' : '.$lot->nb.' adresse'.($lot->nb > 1 ? 's' : '').', '.self::nb((float) $lot->total_recu).' TRX envoyés, '
            .self::nb($total).' TRX débités (compte #'.$u->id.').');
        AvancerLot::dispatch($lot->id);

        return $lot;
    }

    // ------------------------------------------------------------------ USDT, BNB, SOL

    /**
     * Le plan d'un multi-envoi USDT, BNB ou SOL : comme leur retrait (RetraitsChaines) — le
     * coût du réseau mesuré pour chaque adresse, + 5 %, et le taux Tchin, pris dans le montant.
     */
    private static function planChaine(User $u, array $lignes, string $devise): array
    {
        $p = RetraitsChaines::DEVISES[$devise] ?? null;
        if (! $p) {
            throw new \DomainException('Crypto inconnue.');
        }
        $vues = [];
        $prep = [];
        foreach (array_values($lignes) as $i => $l) {
            $n = $i + 1;
            $adresse = trim((string) ($l['adresse'] ?? ''));
            $montant = round((float) ($l['montant'] ?? 0), 6);
            if (! RetraitsChaines::adresseValide($devise, $adresse)) {
                throw new \DomainException("Ligne $n : adresse ".DepotsCrypto::DEVISES[$devise]['nom'].' invalide.');
            }
            if (RetraitsChaines::adresseInterne($devise, $adresse)) {
                throw new \DomainException("Ligne $n : cette adresse appartient à Tchin.");
            }
            $cleVue = $p['reseau'] === 'bsc' ? strtolower($adresse) : $adresse;
            if (isset($vues[$cleVue])) {
                throw new \DomainException("Ligne $n : adresse déjà dans la liste (ligne {$vues[$cleVue]}).");
            }
            $vues[$cleVue] = $n;
            if ($montant < $p['minimum'] || $montant > 1_000_000) {
                throw new \DomainException("Ligne $n : au moins ".self::nb($p['minimum']).' '.$p['nom'].'.');
            }
            if ($p['reseau'] === 'bsc') {
                $contrat = Cache::remember('bsc_contrat_'.strtolower($adresse), 3600, fn () => Bsc::estContrat($adresse));
                if ($contrat === null) {
                    Cache::forget('bsc_contrat_'.strtolower($adresse));
                    throw new \DomainException(RetraitsChaines::MESSAGE_RESEAU);
                }
                if ($contrat) {
                    throw new \DomainException("Ligne $n : cette adresse est un contrat, pas un portefeuille.");
                }
            }
            $dv = Cache::remember('retrait_devis_'.$devise.'_'.$adresse.'_'.round($montant, 2), 20, fn () => RetraitsChaines::devis($devise, $adresse, $montant));
            if ($dv === null) {
                Cache::forget('retrait_devis_'.$devise.'_'.$adresse.'_'.round($montant, 2));
                throw new \DomainException(RetraitsChaines::MESSAGE_RESEAU);
            }
            [$frais, $envoye] = RetraitsChaines::calcul($u, $devise, $montant, $dv['frais']);
            if ($envoye < $p['recu_minimum']) {
                throw new \DomainException("Ligne $n : après les frais, elle recevrait moins de ".self::nb($p['recu_minimum']).' '.$p['nom'].' : augmentez le montant.');
            }
            if (($dv['rente'] ?? 0) > 0 && $envoye < $dv['rente']) {
                throw new \DomainException("Ligne $n : adresse Solana neuve, elle doit recevoir au moins ".self::nb($dv['rente']).' SOL (réserve du réseau).');
            }
            $prep[] = ['adresse' => $adresse, 'montant' => $montant, 'frais' => $frais, 'activation' => 0.0, 'envoye' => $envoye, 'devis' => $dv];
        }

        return [
            'lignes' => $prep,
            'total'  => round(array_sum(array_column($prep, 'montant')), 6),
            'recu'   => round(array_sum(array_column($prep, 'envoye')), 6),
            'frais'  => round(array_sum(array_column($prep, 'frais')), 6),
        ];
    }

    private static function demanderChaine(User $u, array $lignes, string $cle, string $devise, ?float $recuVu): EnvoiMultiple
    {
        self::bases($u, $lignes);
        $p = RetraitsChaines::DEVISES[$devise] ?? null;
        if (! $p || ! RetraitsChaines::ouvert($devise)) {
            throw new \DomainException('Les envois en '.($p['nom'] ?? $devise).' sont momentanément fermés.');
        }
        $d = DepotsCrypto::DEVISES[$devise];
        $plan = self::planChaine($u, $lignes, $devise);
        $prep = $plan['lignes'];
        $total = $plan['total'];
        // Le réseau est devenu plus cher depuis le résumé : il le revoit avant que rien parte.
        if ($recuVu !== null && $plan['recu'] < $recuVu - 0.000001) {
            throw new \DomainException('Les frais du réseau viennent d’augmenter : ils recevront '.self::nb($plan['recu']).' '.$p['nom'].'. Vérifiez et recommencez.');
        }
        if (! Sceau::compteSain($u->id) || abs(DepotsCrypto::soldeAttendu($u->id, $devise) - (float) $u->fresh()->{$d['colonne']}) >= 0.00001) {
            throw new \DomainException(RetraitsCrypto::MESSAGE_SECURITE);
        }
        if ((float) $u->fresh()->{$d['colonne']} < $total) {
            throw new \DomainException('Solde '.$p['nom'].' insuffisant : il faut '.self::nb($total).' '.$p['nom'].'.');
        }
        if ((float) $u->fresh()->{$d['colonne']} - DepotsCrypto::enConfirmation($u->id, $devise) < $total) {
            throw new \DomainException(DepotsCrypto::MESSAGE_CONFIRMATION);
        }
        $xof = (float) (DepotsCrypto::xofPar($devise) ?? 0);
        RetraitsChaines::verifierPlafond($u, (int) round($total * $xof));
        // Tchin doit pouvoir tout payer (USDT : l'énergie de chaque ligne, en TRX).
        $dvLot = ['trx' => array_sum(array_map(fn ($x) => (float) ($x['devis']['trx'] ?? 14), $prep))];
        $manque = RetraitsChaines::liquiditeManquante($devise, $plan['recu'], $dvLot, count($prep));
        if ($manque === null) {
            throw new \DomainException(RetraitsChaines::MESSAGE_RESEAU);
        }
        if ($manque !== '') {
            self::alerte('⚠️ Multi-envoi '.$p['nom'].' refusé : portefeuille principal à recharger — '.$manque.' (compte #'.$u->id.', '.count($prep).' adresses). Adresse : '.RetraitsChaines::adresse($devise));
            throw new \DomainException('Les envois en '.$p['nom'].' sont momentanément indisponibles : notre portefeuille est en cours de réapprovisionnement. Réessayez dans quelques minutes.');
        }
        $taux = RetraitsChaines::tauxFrais($u, $devise);

        try {
            $lot = DB::transaction(function () use ($u, $prep, $plan, $total, $cle, $taux, $devise, $d, $p, $xof) {
                $pris = User::whereKey($u->id)->where($d['colonne'], '>=', $total)->decrement($d['colonne'], $total);
                if (! $pris) {
                    throw new \DomainException('Solde '.$p['nom'].' insuffisant.');
                }
                $lot = EnvoiMultiple::create([
                    'jeton' => (string) Str::uuid(), 'user_id' => $u->id, 'genre' => 'crypto', 'cle' => $cle, 'nb' => count($prep),
                    'total_recu' => $plan['recu'], 'total_frais' => $plan['frais'], 'total_debite' => $total, 'statut' => 'en_cours',
                ]);
                foreach ($prep as $i => $x) {
                    $jeton = (string) Str::uuid();
                    $tx = Transaction::withoutEvents(fn () => Transaction::create([
                        'user_id' => $u->id, 'type' => 'payout', 'country' => $u->country, 'method' => $d['methode'],
                        'method_name' => $d['nom'], 'amount' => (int) round($x['montant'] * $xof),
                        'fee' => (int) round($x['frais'] * $xof), 'net' => (int) round($x['envoye'] * $xof),
                        'status' => 'pending', 'env' => 'live', 'provider_token' => strtolower($devise).'out_'.$jeton, 'credited' => true,
                        'source' => 'crypto', 'crypto_montant' => $x['montant'], 'crypto_devise' => $devise,
                    ]));
                    Sceau::sceller($tx->id);
                    RetraitCrypto::create([
                        'jeton' => $jeton, 'user_id' => $u->id, 'transaction_id' => $tx->id, 'cle' => 'lot'.$lot->id.'-'.($i + 1), 'devise' => $devise,
                        'adresse' => $x['adresse'], 'montant' => $x['montant'], 'taux_frais' => $taux, 'frais' => $x['frais'],
                        'activation' => 0, 'envoye' => $x['envoye'], 'statut' => 'attente', 'lot_id' => $lot->id, 'ordre' => $i + 1,
                    ]);
                }

                return $lot;
            });
        } catch (UniqueConstraintViolationException) {
            return EnvoiMultiple::where('user_id', $u->id)->where('cle', $cle)->firstOrFail();
        }

        self::alerte('💸 Multi-envoi '.$p['nom'].' #'.$lot->id.' : '.$lot->nb.' adresse'.($lot->nb > 1 ? 's' : '').', '.self::nb((float) $lot->total_recu).' '.$p['nom'].' envoyés, '
            .self::nb($total).' '.$p['nom'].' débités (compte #'.$u->id.').');
        AvancerLot::dispatch($lot->id);

        return $lot;
    }

    // ------------------------------------------------------------------ Mobile Money

    /**
     * Le plan d'un multi-envoi Mobile Money, sans rien débiter (le résumé
     * l'affiche, la demande s'en sert).
     *
     * Chaque ligne débite le montant saisi. Elle le prend d'abord sur le solde du
     * pays du numéro ; ce qui manque vient des autres soldes UEMOA, les plus gros
     * d'abord, par un transfert entre soldes (frais : Tarifs::transfertSoldes, en
     * %). Puis les frais du réseau qui reçoit, sur ce qui reste. Tout est pris
     * dans le montant : le numéro reçoit le reste.
     */
    public static function planArgent(User $u, array $lignes): array
    {
        $comptes = config('tchin.paydunya_accounts', []);
        $pct = Tarifs::transfertSoldes();
        $fraisDe = fn (int $v) => (int) ceil($v * $pct / 100 - 1e-9);
        $vus = [];
        $prep = [];
        foreach (array_values($lignes) as $i => $l) {
            $n = $i + 1;
            $pays = strtoupper((string) ($l['pays'] ?? ''));
            $methode = (string) ($l['methode'] ?? '');
            $montant = (int) ($l['montant'] ?? 0);
            if (RetraitsArgent::xaf($pays) || empty($comptes[$pays])) {
                throw new \DomainException("Ligne $n : pays non pris en charge (le Cameroun reste à part).");
            }
            if (! RetraitsArgent::verse($pays, $methode)) {
                throw new \DomainException("Ligne $n : ce réseau ne verse pas pour le moment.");
            }
            $tel = NumerosMobile::national($pays, (string) ($l['telephone'] ?? ''));
            $v = NumerosMobile::verifier($pays, $methode, $tel);
            if ($v['ok'] === false) {
                throw new \DomainException("Ligne $n : ".($v['message'] ?? 'numéro invalide pour ce réseau.'));
            }
            if (isset($vus[$pays.$tel])) {
                throw new \DomainException("Ligne $n : numéro déjà dans la liste (ligne {$vus[$pays.$tel]}).");
            }
            $vus[$pays.$tel] = $n;
            if ($montant < RetraitsArgent::MINIMUM || $montant > RetraitsArgent::MAXIMUM) {
                throw new \DomainException("Ligne $n : entre ".number_format(RetraitsArgent::MINIMUM, 0, ',', ' ').' et '.number_format(RetraitsArgent::MAXIMUM, 0, ',', ' ').' FCFA.');
            }
            $prep[] = ['n' => $n, 'pays' => $pays, 'methode' => $methode, 'tel' => $tel, 'montant' => $montant,
                'taux' => RetraitsArgent::tauxFrais($u, $pays, $methode), 'parts' => []];
        }
        $total = array_sum(array_column($prep, 'montant'));

        // Les soldes UEMOA mis en commun.
        $soldes = CountryBalance::where('user_id', $u->id)->pluck('balance', 'country')
            ->map(fn ($v) => (int) $v)->filter(fn ($v, $p) => ! RetraitsArgent::xaf((string) $p) && ! empty($comptes[$p]) && $v > 0)->all();
        if (array_sum($soldes) < $total) {
            throw new \DomainException('Solde insuffisant : il faut '.self::f($total).' ; vos soldes UEMOA réunis font '.self::f(array_sum($soldes)).'.');
        }
        $reste = $soldes;
        // 1. Chaque ligne prend d'abord sur le solde du pays du numéro (pas de transfert).
        foreach ($prep as &$p) {
            $pris = min($p['montant'], $reste[$p['pays']] ?? 0);
            if ($pris > 0) {
                $p['parts'][$p['pays']] = $pris;
                $reste[$p['pays']] -= $pris;
            }
        }
        unset($p);
        // 2. Le manque, sur les autres soldes, les plus gros d'abord (le moins de transferts possible).
        foreach ($prep as &$p) {
            $manque = $p['montant'] - array_sum($p['parts']);
            while ($manque > 0) {
                arsort($reste);
                $c = array_key_first(array_filter($reste, fn ($v) => $v > 0));
                if ($c === null) {
                    throw new \DomainException('Solde insuffisant.');
                }
                $part = min($manque, $reste[$c]);
                $p['parts'][$c] = ($p['parts'][$c] ?? 0) + $part;
                $reste[$c] -= $part;
                $manque -= $part;
            }
            $p['frais_transfert'] = 0;
            foreach ($p['parts'] as $c => $v) {
                if ($c !== $p['pays']) {
                    $p['frais_transfert'] += $fraisDe($v);
                }
            }
            // Ce qui part du solde du pays du numéro, puis les frais du réseau dessus.
            $p['brut'] = $p['montant'] - $p['frais_transfert'];
            $p['frais_reseau'] = RetraitsArgent::frais($p['brut'], $p['taux']);
            $p['net'] = $p['brut'] - $p['frais_reseau'];
            $p['frais'] = $p['frais_transfert'] + $p['frais_reseau'];
            if ($p['net'] < RetraitsArgent::minimumNet($p['methode'])) {
                throw new \DomainException("Ligne {$p['n']} : après les frais, le numéro recevrait moins de "
                    .RetraitsArgent::minimumNet($p['methode']).' FCFA, le minimum de ce réseau : augmentez le montant.');
            }
        }
        unset($p);

        // Les transferts entre soldes, regroupés par sens (Bénin → Togo…).
        $transferts = [];
        foreach ($prep as $p) {
            foreach ($p['parts'] as $c => $v) {
                if ($c === $p['pays']) {
                    continue;
                }
                $k = $c.'>'.$p['pays'];
                $transferts[$k] ??= ['de' => $c, 'vers' => $p['pays'], 'montant' => 0, 'frais' => 0];
                $transferts[$k]['montant'] += $v;
                $transferts[$k]['frais'] += $fraisDe($v);
            }
        }
        foreach ($transferts as &$t) {
            $t['net'] = $t['montant'] - $t['frais'];
        }
        unset($t);

        return [
            'lignes' => $prep, 'transferts' => array_values($transferts), 'taux_transfert' => $pct,
            'total' => $total, 'recu' => array_sum(array_column($prep, 'net')), 'frais' => array_sum(array_column($prep, 'frais')),
        ];
    }

    public static function demanderArgent(User $u, array $lignes, string $cle): EnvoiMultiple
    {
        if ($deja = EnvoiMultiple::where('user_id', $u->id)->where('cle', $cle)->first()) {
            return $deja;
        }
        self::bases($u, $lignes);
        $plan = self::planArgent($u, $lignes);
        if (! Sceau::compteSain($u->id)) {
            throw new \DomainException(RetraitsArgent::MESSAGE_SECURITE);
        }
        $total = $plan['total'];
        $parPays = [];
        foreach ($plan['lignes'] as $p) {
            foreach ($p['parts'] as $c => $v) {
                $parPays[$c] = ($parPays[$c] ?? 0) + $v;
            }
        }

        try {
            $lot = DB::transaction(function () use ($u, $plan, $total, $cle, $parPays) {
                // Débit atomique, pays par pays : si un solde a bougé entre-temps, rien ne passe.
                foreach ($parPays as $c => $v) {
                    $pris = CountryBalance::where('user_id', $u->id)->where('country', $c)->where('balance', '>=', $v)->decrement('balance', $v);
                    if (! $pris) {
                        throw new \DomainException('Vos soldes ont changé entre-temps. Réessayez.');
                    }
                }
                User::whereKey($u->id)->decrement('balance', $total);
                $lot = EnvoiMultiple::create([
                    'jeton' => (string) Str::uuid(), 'user_id' => $u->id, 'genre' => 'argent', 'cle' => $cle, 'nb' => count($plan['lignes']),
                    'total_recu' => $plan['recu'], 'total_frais' => $plan['frais'], 'total_debite' => $total, 'statut' => 'en_cours',
                    // Le miroir chez PayDunya, fait avant les versements (tresorerie()).
                    'transferts' => array_map(fn ($t) => $t + ['statut' => 'attente', 'jeton' => null, 'soumis_at' => null, 'tentatives' => 0], $plan['transferts']),
                ]);
                // 1. Les transferts entre soldes, au relevé (sans avis : un seul pour le lot, à la fin).
                //    Le registre est déjà juste : chaque solde a été débité de sa part ci-dessus.
                foreach ($plan['transferts'] as $t) {
                    $trf = Transaction::withoutEvents(fn () => Transaction::create([
                        'user_id' => $u->id, 'type' => 'transfer', 'country' => $t['de'], 'method' => 'transfer-'.strtolower($t['vers']),
                        'method_name' => 'Transfert '.$t['de'].' → '.$t['vers'], 'amount' => $t['montant'], 'fee' => $t['frais'], 'net' => $t['net'],
                        'status' => 'completed', 'env' => 'live', 'provider_token' => 'trf_lot'.$lot->id.'_'.strtolower($t['de'].$t['vers']),
                        'credited' => true, 'source' => 'envoi_multiple',
                    ]));
                    Sceau::sceller($trf->id);
                }
                // 2. Les versements, chacun depuis le solde du pays du numéro.
                foreach ($plan['lignes'] as $i => $p) {
                    $jeton = (string) Str::uuid();
                    $tx = Transaction::withoutEvents(fn () => Transaction::create([
                        'user_id' => $u->id, 'type' => 'payout', 'country' => $p['pays'], 'method' => $p['methode'],
                        'method_name' => Payments::methodName($p['methode']), 'amount' => $p['brut'], 'fee' => $p['frais_reseau'],
                        'net' => $p['net'], 'customer_phone' => $p['tel'], 'status' => 'pending', 'env' => 'live',
                        'provider_token' => 'ret_'.$jeton, 'credited' => true, 'source' => 'retrait',
                    ]));
                    Sceau::sceller($tx->id);
                    RetraitArgent::create([
                        'jeton' => $jeton, 'user_id' => $u->id, 'transaction_id' => $tx->id, 'cle' => 'lot'.$lot->id.'-'.($i + 1),
                        'pays_source' => $p['pays'], 'pays_reception' => $p['pays'], 'methode' => $p['methode'],
                        'telephone' => $p['tel'], 'montant' => $p['brut'], 'taux_frais' => $p['taux'], 'frais' => $p['frais_reseau'],
                        'net' => $p['net'], 'etape' => 'versement', 'statut' => 'en_cours',
                        'lot_id' => $lot->id, 'ordre' => $i + 1,
                    ]);
                }

                return $lot;
            });
        } catch (UniqueConstraintViolationException) {
            return EnvoiMultiple::where('user_id', $u->id)->where('cle', $cle)->firstOrFail();
        }

        $trf = array_map(fn ($t) => $t['de'].'→'.$t['vers'].' '.self::f($t['montant']), $plan['transferts']);
        self::alerte('💸 Multi-envoi Mobile Money #'.$lot->id.' : '.$lot->nb.' numéro'.($lot->nb > 1 ? 's' : '').', '.self::f((int) $lot->total_recu).' envoyés, '
            .self::f($total).' débités (compte #'.$u->id.')'.($trf ? ' ; transferts : '.implode(', ', $trf) : '').'.');
        AvancerLot::dispatch($lot->id);

        return $lot;
    }

    /**
     * Les transferts entre soldes, côté PayDunya : du compte du pays d'où vient
     * l'argent vers celui du pays du numéro, AVANT les versements — chaque compte
     * PayDunya garde ainsi ce que les marchands y ont. Même règle que les
     * retraits : jeton noté avant la soumission, tout doute tranché par
     * check-status. Un transfert impossible (3 essais) est abandonné et signalé :
     * financer() approvisionnera le compte au moment de payer. True quand tous sont
     * finis.
     */
    private static function tresorerie(EnvoiMultiple $lot): bool
    {
        $liste = $lot->transferts ?? [];
        if (! $liste) {
            return true;
        }
        $comptes = config('tchin.paydunya_accounts', []);
        $pd = app(Paydunya::class);
        foreach ($liste as $i => $t) {
            if (in_array($t['statut'], ['fait', 'abandon', 'suspens'], true)) {
                continue;
            }
            $maj = function (array $champs) use ($lot, $i, &$liste, &$t) {
                $liste[$i] = $t = array_merge($liste[$i], $champs);
                $lot->transferts = $liste;
                $lot->save();
            };
            $abandon = function (string $pourquoi) use ($maj, $lot, $t) {
                $maj(['statut' => 'abandon', 'erreur' => $pourquoi]);
                self::alerte('⚠️ Multi-envoi #'.$lot->id.' : transfert PayDunya '.$t['de'].' → '.$t['vers'].' ('.self::f((int) $t['net']).') abandonné — '
                    .$pourquoi.'. Les versements partent quand même (compte '.$t['vers'].' approvisionné au besoin) : à rééquilibrer.');
            };
            if ((int) $t['net'] <= 0) {
                $maj(['statut' => 'fait']);

                continue;
            }
            if (empty($t['jeton'])) {
                $init = $pd->disburseInitiate([
                    'account_alias'        => $comptes[$t['vers']] ?? '',
                    'amount'               => (int) $t['net'],
                    'withdraw_mode'        => 'paydunya',
                    'debit_account_number' => $comptes[$t['de']] ?? '',
                    'callback_url'         => url('/api/paydunya/ipn'),
                ]);
                if (($init['response_code'] ?? null) !== '00' || empty($init['disburse_token'])) {
                    $texte = trim(($init['response_code'] ?? '').' '.($init['response_text'] ?? $init['description'] ?? $init['error'] ?? 'sans réponse'));
                    $maj(['tentatives' => (int) $t['tentatives'] + 1, 'erreur' => mb_substr($texte, 0, 200)]);
                    if ($t['tentatives'] >= 3) {
                        $abandon($texte);

                        continue;
                    }

                    return false;
                }
                $maj(['jeton' => $init['disburse_token']]);
            }
            $st = RetraitsArgent::soumettreOuLire((string) $t['jeton'], $t['soumis_at'], fn () => $maj(['soumis_at' => now()->toIso8601String()]));
            if ($st === 'success') {
                $maj(['statut' => 'fait', 'fait_at' => now()->toIso8601String(), 'erreur' => null]);
                Cache::forget('soldes_paydunya');

                continue;
            }
            if ($st === 'failed') {
                // Pas eu lieu : un nouveau jeton (3 fois au plus).
                $maj(['jeton' => null, 'soumis_at' => null, 'tentatives' => (int) $t['tentatives'] + 1, 'erreur' => 'refusé par PayDunya']);
                if ($t['tentatives'] >= 3) {
                    $abandon('refusé 3 fois par PayDunya');

                    continue;
                }

                return false;
            }
            // pending, created (resoumis au prochain passage), inconnu : on attend — 10 minutes au plus.
            if ($lot->created_at->lt(now()->subMinutes(10))) {
                $maj(['statut' => 'suspens', 'erreur' => 'toujours « '.$st.' » après 10 min']);
                self::alerte('⏳ Multi-envoi #'.$lot->id.' : transfert PayDunya '.$t['de'].' → '.$t['vers'].' toujours « '.$st.' » après 10 min (jeton '
                    .$t['jeton'].'). Les versements partent ; à vérifier.');

                continue;
            }

            return false;
        }

        return true;
    }

    // ------------------------------------------------------------------ L'avancement, ligne après ligne

    /** Fait partir les lignes dans l'ordre : la suivante dès que la précédente est finie. */
    public static function avancer(int $id): string
    {
        $verrou = Cache::lock('lot_'.$id, 150);
        if (! $verrou->get()) {
            return (string) (EnvoiMultiple::whereKey($id)->value('statut') ?? 'en_cours');
        }
        try {
            @set_time_limit(150);
            $lot = EnvoiMultiple::find($id);
            if (! $lot || $lot->statut !== 'en_cours') {
                return $lot?->statut ?? 'termine';
            }
            $lot->touch();
            if ($lot->genre === 'argent' && ! self::tresorerie($lot)) {
                AvancerLot::dispatch($id)->delay(now()->addSeconds(5));

                return 'en_cours';
            }
            $debut = microtime(true);
            while (microtime(true) - $debut < 80) {
                $ligne = self::suivante($lot);
                if (! $ligne) {
                    self::terminer($lot);

                    return 'termine';
                }
                if ($lot->genre === 'crypto') {
                    $st = ($ligne->devise ?: 'TRX') === 'TRX'
                        ? ($ligne->statut === 'attente' ? RetraitsCrypto::envoyer($ligne) : RetraitsCrypto::verifier($ligne))
                        : ($ligne->statut === 'attente' ? RetraitsChaines::envoyer($ligne) : RetraitsChaines::verifier($ligne));
                    if (in_array($st, ['confirme', 'echoue'], true)) {
                        continue; // la suivante, tout de suite
                    }
                    AvancerLot::dispatch($id)->delay(now()->addSeconds(3)); // dans un bloc d'ici quelques secondes

                    return 'en_cours';
                }
                $st = RetraitsArgent::avancer($ligne->id);
                $ligne->refresh();
                if ($st !== 'en_cours' || $ligne->statut_pd === 'pending') {
                    continue; // réussie, échouée ou chez l'opérateur : la suivante
                }
                AvancerLot::dispatch($id)->delay(now()->addSeconds(5));

                return 'en_cours';
            }
            AvancerLot::dispatch($id);

            return 'en_cours';
        } catch (\Throwable $e) {
            Log::error('Multi-envoi #'.$id.' : '.$e->getMessage());

            return 'en_cours';
        } finally {
            $verrou->release();
        }
    }

    /** La première ligne pas encore finie (chez l'opérateur = finie pour le lot). */
    private static function suivante(EnvoiMultiple $lot): RetraitArgent|RetraitCrypto|null
    {
        return $lot->genre === 'crypto'
            ? RetraitCrypto::where('lot_id', $lot->id)->whereNotIn('statut', ['confirme', 'echoue'])->orderBy('ordre')->first()
            : RetraitArgent::where('lot_id', $lot->id)->where('statut', 'en_cours')
                ->where(fn ($q) => $q->whereNull('statut_pd')->orWhere('statut_pd', '!=', 'pending'))->orderBy('ordre')->first();
    }

    private static function terminer(EnvoiMultiple $lot): void
    {
        $r = self::compte($lot);
        $pris = EnvoiMultiple::whereKey($lot->id)->where('statut', 'en_cours')
            ->update(['statut' => 'termine', 'fini_at' => now(), 'resultat' => json_encode($r)]);
        if (! $pris) {
            return;
        }
        $texte = $r['reussis'].' envoi'.($r['reussis'] > 1 ? 's' : '').' réussi'.($r['reussis'] > 1 ? 's' : '')
            .($r['echoues'] ? ', '.$r['echoues'].' échoué'.($r['echoues'] > 1 ? 's' : '').' (remboursé'.($r['echoues'] > 1 ? 's' : '').')' : '')
            .($r['operateur'] ? ', '.$r['operateur'].' encore chez l’opérateur' : '').' sur '.$lot->nb.'.';
        try {
            Avis::envoyer($lot->user, new Avis('retrait', 'Multi-envoi terminé', $texte, null, '-', route('dashboard')));
        } catch (\Throwable $e) {
            Log::warning('Avis multi-envoi #'.$lot->id.' : '.$e->getMessage());
        }
        self::alerte('✅ Multi-envoi #'.$lot->id.' terminé : '.$texte);
    }

    /** Le lot est-il encore en cours (les lignes se taisent alors, l'avis part à la fin) ? */
    public static function enCours(?int $lotId): bool
    {
        return $lotId && EnvoiMultiple::whereKey($lotId)->value('statut') === 'en_cours';
    }

    /** Chaque minute : les lots en cours qui ne bougent plus reprennent. */
    public static function rattraper(): int
    {
        $n = 0;
        EnvoiMultiple::where('statut', 'en_cours')->where('updated_at', '<', now()->subMinute())->orderBy('id')->limit(10)->pluck('id')
            ->each(function ($id) use (&$n) { self::avancer((int) $id) === 'termine' && $n++; });

        return $n;
    }

    // ------------------------------------------------------------------ Pour la fenêtre

    public static function etat(EnvoiMultiple $lot): array
    {
        $lignes = $lot->genre === 'crypto'
            ? RetraitCrypto::where('lot_id', $lot->id)->orderBy('ordre')->get()
            : RetraitArgent::where('lot_id', $lot->id)->orderBy('ordre')->get();
        $courante = null;
        $out = [];
        $devise = $lot->genre === 'crypto' ? (string) ($lignes->first()?->devise ?: 'TRX') : null;
        foreach ($lignes as $l) {
            if ($lot->genre === 'crypto') {
                $st = match ($l->statut) { 'confirme' => 'reussi', 'echoue' => 'echoue', default => 'attente' };
                $lien = $devise === 'TRX' ? 'https://tronscan.org/#/transaction/' : (RetraitsChaines::DEVISES[$devise]['lien'] ?? null);
                $item = ['libelle' => RetraitsCrypto::court($l->adresse), 'montant' => (float) $l->envoye,
                    'lien' => in_array($l->statut, ['envoye', 'confirme'], true) && $l->txid && $lien ? $lien.$l->txid : null];
            } else {
                $st = match (true) {
                    $l->statut === 'reussi' => 'reussi', $l->statut === 'echoue' => 'echoue',
                    $l->statut_pd === 'pending' => 'operateur', default => 'attente',
                };
                $item = ['libelle' => $l->telephone, 'pays' => $l->pays_reception, 'methode' => $l->methode, 'montant' => (int) $l->net, 'motif' => $l->motif];
            }
            if ($st === 'attente' && $courante === null && $lot->statut === 'en_cours') {
                $st = 'en_cours';
                $courante = $l->ordre;
            }
            $out[] = ['ordre' => $l->ordre, 'statut' => $st] + $item;
        }

        return [
            'jeton' => $lot->jeton, 'genre' => $lot->genre, 'devise' => $devise, 'statut' => $lot->statut, 'nb' => $lot->nb,
            'total_recu' => (float) $lot->total_recu, 'total_frais' => (float) $lot->total_frais, 'total_debite' => (float) $lot->total_debite,
            'resultat' => $lot->resultat ?? self::compte($lot), 'lignes' => $out,
            'transferts' => array_map(fn ($t) => ['de' => $t['de'], 'vers' => $t['vers'], 'montant' => (int) $t['montant'], 'frais' => (int) $t['frais'], 'net' => (int) $t['net']],
                $lot->transferts ?? []),
        ];
    }

    private static function compte(EnvoiMultiple $lot): array
    {
        if ($lot->genre === 'crypto') {
            $q = fn () => RetraitCrypto::where('lot_id', $lot->id);

            return ['reussis' => $q()->where('statut', 'confirme')->count(), 'echoues' => $q()->where('statut', 'echoue')->count(), 'operateur' => 0];
        }
        $q = fn () => RetraitArgent::where('lot_id', $lot->id);

        return [
            'reussis' => $q()->where('statut', 'reussi')->count(),
            'echoues' => $q()->where('statut', 'echoue')->count(),
            'operateur' => $q()->where('statut', 'en_cours')->where('statut_pd', 'pending')->count(),
        ];
    }

    // ------------------------------------------------------------------ Outils

    private static function bases(User $u, array $lignes): void
    {
        if (($u->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Votre compte doit être vérifié pour envoyer de l’argent.');
        }
        if (! $lignes) {
            throw new \DomainException('Ajoutez au moins un destinataire.');
        }
        if (count($lignes) > self::MAX_LIGNES) {
            throw new \DomainException('Au plus '.self::MAX_LIGNES.' destinataires par envoi.');
        }
    }

    private static function f(int $n): string
    {
        return number_format($n, 0, ',', "\u{202F}")."\u{00A0}FCFA";
    }

    private static function nb(float $n): string
    {
        return rtrim(rtrim(number_format($n, 6, ',', "\u{202F}"), '0'), ',');
    }

    private static function alerte(string $texte): void
    {
        try {
            app(NotificationEquipe::class)->alerte($texte);
        } catch (\Throwable) {
        }
    }
}
