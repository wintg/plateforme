<?php

namespace App\Services;

use App\Models\AdresseCrypto;
use App\Models\DepotCrypto;
use App\Models\FraisMarchand;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\Avis;
use App\Support\Tron;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Les dépôts en TRON, du début à la fin (25 sept. 2026).
 *
 *  - Chaque client a UNE adresse TRON fixe (adresses_crypto). Le réseau fait
 *    payer 1,1 TRX de « déblocage » (activation) au premier virement reçu par
 *    une adresse : avec une adresse fixe, le client ne le paie qu'une fois.
 *  - creer()     : le client dit combien de TRX il veut sur son solde ; les
 *                  frais Tchin (2 %) S'AJOUTENT ; on garde
 *                  sa demande (depots_crypto) pour l'écran de paiement.
 *  - surveiller(): toutes les ~15 s (commande crypto:surveiller), les
 *                  virements CONFIRMÉS reçus par les adresses actives sont lus.
 *                  Chaque virement nouveau (txid jamais vu) est crédité UNE
 *                  fois : reçu − frais sur le solde TRX du client. verifier()
 *                  fait de même à la demande (la fenêtre du client).
 *  - rapatrier() : ensuite, tout ce qui est sur l'adresse part vers le
 *                  portefeuille principal de Tchin. Depuis le 27 sept. 2026, les
 *                  dépôts du client s'ACCUMULENT sur son adresse et partent
 *                  ensemble quand l'envoi est gratuit (bande passante du jour ;
 *                  sinon le réseau prend 0,268 TRX) — tout de suite si un retrait
 *                  manque de fonds, et au plus tard après 24 h. Un retrait peut
 *                  aussi être payé directement depuis une adresse de dépôt
 *                  (RetraitsCrypto::payeur).
 *
 * On compte les VIREMENTS reçus, jamais un solde : le 25 sept. 2026, un calcul
 * par le solde a crédité deux fois un dépôt (le rapatriement n'apparaissait
 * qu'une minute plus tard dans le solde confirmé).
 *
 * L'USDT sur TRON (TRC-20), depuis le 29 sept. 2026 : la MÊME adresse fixe reçoit
 * aussi l'USDT (le contrat officiel seulement, Tron::USDT). Crédité sur
 * users.solde_usdt, relevé « crypto-usdt », frais 2 %. L'USDT
 * reste sur l'adresse du client (pas de renvoi : chaque mouvement d'USDT coûte
 * ≈ 6,4 TRX d'énergie au réseau ; les retraits le paieront, au prix réel).
 *
 * Crédit rapide (29 sept. 2026, « la confirmation du réseau dure trop ») : quand
 * le client attend devant son écran (une demande en cours), un virement TRX ou
 * USDT est crédité dès qu'il est DANS UN BLOC (≈ 3 à 10 s, comme les grandes
 * plateformes : une confirmation), sans attendre qu'il soit solidifié (≈ 1 min,
 * 19 blocs). Jusque-là il est « en confirmation » (depots_crypto.definitif_at
 * vide) : ce montant ne peut pas sortir de Tchin (enConfirmation : retraits,
 * multi-envoi, envois TRX) et l'adresse n'est pas renvoyée au principal. Pas
 * définitif après 15 minutes : l'équipe est prévenue.
 */
class DepotsCrypto
{
    /** Le plus petit dépôt demandé : 5 TRX. */
    public const MINIMUM = 1;

    public const MAXIMUM = 1_000_000;

    /**
     * Frais Tchin minimum en TRX : aucun depuis le 29 sept. 2026. Le vrai coût d'un
     * dépôt TRON pour Tchin est nul (le renvoi au principal attend la bande passante
     * gratuite de l'adresse) ; les 2 % couvrent le cashback (1 %) et laissent 1 %.
     */
    public const FRAIS_MINIMUM = 0.0;

    /**
     * L'USDT (TRC-20) coûte de l'énergie à l'EXPÉDITEUR, quel que soit le montant :
     * ≈ 64 285 unités vers une adresse qui a déjà de l'USDT, ≈ 130 285 vers une
     * adresse qui n'en a jamais eu (relevé sur 49 vrais virements, 28 sept. 2026),
     * à 100 sun l'unité (paramètre getEnergyFee du réseau, 29 sept. 2026).
     */
    public const ENERGIE_USDT_DEJA = 64_285;

    public const ENERGIE_USDT_NEUVE = 130_285;

    public const PRIX_ENERGIE_SUN = 100;

    /** Le déblocage (activation) d'une adresse neuve par le réseau TRON : 1 TRX + 0,1 TRX, payés par l'expéditeur. */
    public const DEBLOCAGE = 1.1;

    /** En dessous de 1 TRX reçu : de la poussière (souvent du spam), pas un dépôt. */
    public const SEUIL_SUN = 1_000_000;

    /** La demande est annoncée valable 1 heure ; les adresses sont surveillées de près 24 heures. */
    public const VALIDITE_MINUTES = 60;

    public const SURVEILLANCE_HEURES = 24;

    /** Un crédit rapide pas encore définitif après ce délai : l'équipe est prévenue. */
    public const CONFIRMATION_ALERTE_MINUTES = 15;

    public const MESSAGE_CONFIRMATION = 'Votre dernier dépôt est encore en confirmation sur le réseau (moins d’une minute). Réessayez dans un instant.';

    /** Assez de bande passante gratuite pour un virement (≈ 268 points, avec de la marge). */
    public const BANDE_PASSANTE_ENVOI = 300;

    /**
     * Les minimums (29 sept. 2026, « le vrai minimum de chaque réseau ») : le plus
     * petit montant que le réseau accepte vers notre adresse et qu'on distingue du spam.
     *  - TRX, USDT : le réseau n'a pas de minimum ; en dessous de 1, ce sont les
     *    envois d'« empoisonnement d'adresse » (0,000001 à 0,1) qu'on ignore : 1.
     *  - BNB : pas de minimum ; le renvoi au principal coûte 21 000 gaz × 0,05 gwei
     *    = 0,00000105 BNB, 1 % de 0,0001 BNB : 0,0001.
     *  - SOL : une adresse vide doit recevoir au moins la réserve de rente
     *    (0,00065024 SOL le 29 sept. 2026, 0,00089088 avant) : 0,001.
     * Frais : 2 % partout, sans palier (le coût de Tchin est proportionnel : le
     * cashback de 1 %), LUS EN BASE : payment_methods (type crypto, codes tron, usdt,
     * bnb, sol ; « moyen » ci-dessous), modifiables dans /wintg/moyens — comme la page
     * Tarifs et l'accueil. « taux » ne sert que si la ligne manque. Le minimum de frais
     * = le vrai coût du renvoi + 20 % (TRON : nul ; BNB : 0,000002 ; SOL : 0,000006).
     * Réglages « crypto_depot_min_{code} » et « crypto_depot_frais_min_{code} » pour
     * changer les minimums sans code.
     *
     * Les cryptos déposables (29 sept. 2026) : minimum demandé, frais minimum,
     * seuil de poussière (en dessous : ignoré), colonne du solde, relevé (method,
     * method_name, préfixe du provider_token), réseau. TRX et USDT arrivent sur
     * l'adresse TRON fixe du client (ce service) ; BNB et SOL sur ses adresses
     * BNB Chain et Solana (App\Services\DepotsChaines), crédités ici aussi.
     */
    public const DEVISES = [
        'TRX'  => ['minimum' => 1, 'frais_minimum' => 0.0, 'seuil' => 1.0, 'colonne' => 'solde_trx', 'methode' => 'crypto-tron', 'nom' => 'TRON', 'prefixe' => 'tron_', 'taux' => 2.0, 'reseau' => 'tron', 'moyen' => 'tron'],
        'USDT' => ['minimum' => 1, 'frais_minimum' => 0.0, 'seuil' => 1.0, 'colonne' => 'solde_usdt', 'methode' => 'crypto-usdt', 'nom' => 'USDT (TRC-20)', 'prefixe' => 'usdt_', 'taux' => 2.0, 'reseau' => 'tron', 'moyen' => 'usdt'],
        'BNB'  => ['minimum' => 0.0001, 'frais_minimum' => 0.000002, 'seuil' => 0.0001, 'colonne' => 'solde_bnb', 'methode' => 'crypto-bnb', 'nom' => 'BNB (BNB Chain)', 'prefixe' => 'bsc_', 'taux' => 2.0, 'reseau' => 'bsc', 'moyen' => 'bnb'],
        'SOL'  => ['minimum' => 0.001, 'frais_minimum' => 0.000006, 'seuil' => 0.001, 'colonne' => 'solde_sol', 'methode' => 'crypto-sol', 'nom' => 'Solana (SOL)', 'prefixe' => 'sol_', 'taux' => 2.0, 'reseau' => 'sol', 'moyen' => 'sol'],
        // TON (17 oct. 2026) : l'adresse du principal + le commentaire du client (App\Services\DepotsTon).
        // Envoyer coûte ≈ 0,0055 TON au client ; en dessous de 0,05 TON : de la poussière.
        // Toncoin s'appelle Gram (GRAM) depuis le 15 juin 2026 (vote de la communauté) ; le réseau garde le nom TON.
        'GRAM' => ['minimum' => 0.1, 'frais_minimum' => 0.0, 'seuil' => 0.05, 'colonne' => 'solde_ton', 'methode' => 'crypto-ton', 'nom' => 'Gram (GRAM)', 'prefixe' => 'ton_', 'taux' => 2.0, 'reseau' => 'ton', 'moyen' => 'ton'],
    ];

    public static function devise(?string $d): string
    {
        $d = strtoupper((string) $d);
        // L'ancien symbole de Gram (17 oct. 2026) : TON → GRAM.
        if ($d === 'TON') {
            $d = 'GRAM';
        }

        return isset(self::DEVISES[$d]) ? $d : 'TRX';
    }

    /** Le plus petit dépôt demandé dans cette crypto (réglage « crypto_depot_min_{code} », sinon 5). */
    public static function minimum(string $devise = 'TRX'): float
    {
        $d = self::devise($devise);
        $v = Setting::get('crypto_depot_min_'.strtolower($d));

        return is_numeric($v) && (float) $v > 0 ? (float) $v : (float) self::DEVISES[$d]['minimum'];
    }

    /**
     * Le solde USDT que ses transactions scellées expliquent : dépôts crédités et
     * USDT reçus − retraits non échoués et USDT envoyés (comme pour le TRX,
     * RetraitsCrypto::soldeAttendu). Contrôlé par tchin:integrite.
     */
    public static function soldeUsdtAttendu(int $userId): float
    {
        return self::soldeAttendu($userId, 'USDT');
    }

    /** Pareil pour chaque crypto hors TRX (USDT, BNB, SOL) : ce que ses transactions scellées expliquent. */
    public static function soldeAttendu(int $userId, string $devise): float
    {
        $methode = self::DEVISES[self::devise($devise)]['methode'];
        // Depuis le 2 oct. 2026 : aussi les commandes payées en crypto (type « payment », réelles).
        $entrees = (float) Transaction::where('user_id', $userId)->where('method', $methode)
            ->where(fn ($q) => $q->whereIn('type', ['deposit', 'transfer_in'])->orWhere(fn ($p) => $p->where('type', 'payment')->where('env', 'live')))
            ->where('status', 'completed')->sum('crypto_montant');
        $sorties = (float) Transaction::where('user_id', $userId)->where('method', $methode)
            ->where(fn ($q) => $q->where(fn ($p) => $p->where('type', 'payout')->whereIn('status', ['pending', 'completed']))
                ->orWhere(fn ($e) => $e->where('type', 'transfer_out')->where('status', 'completed')))
            ->sum('crypto_montant');

        return round($entrees - $sorties, 6);
    }

    /** Combien de francs CFA vaut 1 unité de cette crypto (null si aucun cours). */
    public static function xofPar(string $devise = 'TRX'): ?float
    {
        return match (self::devise($devise)) {
            'USDT'  => CryptoRate::xofPerUsdt(),
            'TRX'   => Taux::xofParTrx(),
            default => Taux::xofParCryptos()[self::devise($devise)] ?? null,
        };
    }

    /** La ligne de cette crypto dans les moyens de paiement (type crypto) : celle du pays donné d'abord, allumée d'abord. */
    public static function moyen(string $devise, ?string $pays = null): ?PaymentMethod
    {
        return PaymentMethod::where('type', 'crypto')->where('code', self::DEVISES[self::devise($devise)]['moyen'])
            ->when($pays, fn ($q) => $q->orderByRaw('country = ? desc', [$pays]))
            ->orderByDesc('active')->orderBy('id')->first();
    }

    /**
     * Ouverte au dépôt ? Une ligne allumée, avec l'encaissement, dans un pays où Tchin
     * travaille. Éteinte (ou encaissement coupé) dans /wintg/moyens : fermée.
     */
    public static function ouvert(string $devise): bool
    {
        return PaymentMethod::where('type', 'crypto')->where('code', self::DEVISES[self::devise($devise)]['moyen'])
            ->where('active', true)->where('payin', true)->pluck('country')
            ->contains(fn ($pays) => \App\Support\Pays::actif($pays));
    }

    /** Le logo de la crypto, celui de sa ligne en base (le même que Tarifs et l'accueil). */
    public static function logo(string $devise): ?string
    {
        return \App\Support\Logo::url(self::moyen($devise)?->img);
    }

    /**
     * Taux des frais de dépôt crypto : les frais personnalisés du client s'il en a
     * (administration, fiche du marchand), sinon l'encaissement de la crypto dans les
     * moyens de paiement (son pays d'abord), le « taux » de DEVISES à défaut.
     */
    public static function tauxFrais(?User $u = null, string $devise = 'TRX'): float
    {
        if ($u && ($perso = FraisMarchand::taux($u->id, 'depot_crypto')) !== null) {
            return round($perso, 5);
        }
        $m = self::moyen($devise, $u?->country);

        return round(((float) ($m?->payin_fee ?? self::DEVISES[self::devise($devise)]['taux'])) / 100, 5);
    }

    /** Le taux d'une RECHARGE (19 oct. 2026) : celui de la grille, moins la réduction du jour si la crypto est le moyen tiré (Promo). */
    public static function tauxDepot(?User $u, string $devise = 'TRX'): float
    {
        $t = self::tauxFrais($u, $devise);

        return $u && Promo::moyenCompte($u) === 'crypto' ? round(max(0.0, $t - Promo::taux()), 5) : $t;
    }

    /** Le minimum de frais : TRX = le sien s'il en a un, sinon aucun ; les autres = réglage, sinon le vrai coût du renvoi + 20 %. */
    public static function fraisMinimum(?User $u = null, string $devise = 'TRX'): float
    {
        if (self::devise($devise) !== 'TRX') {
            $v = Setting::get('crypto_depot_frais_min_'.strtolower(self::devise($devise)));

            return is_numeric($v) ? max(0.0, (float) $v) : (float) self::DEVISES[self::devise($devise)]['frais_minimum'];
        }

        return $u ? (FraisMarchand::minimum($u->id, 'depot_crypto') ?? self::FRAIS_MINIMUM) : self::FRAIS_MINIMUM;
    }

    /** Les frais Tchin pour ce montant voulu sur le solde : le taux, et au moins le minimum. */
    public static function frais(float $montant, float $taux, ?float $minimum = null): float
    {
        return max(round($montant * $taux, 6), $minimum ?? self::FRAIS_MINIMUM);
    }

    /** Ce qui va sur le solde pour ce qui est reçu : l'inverse de montant + frais(montant). */
    public static function crediteDepuis(float $recu, float $taux, ?float $minimum = null): float
    {
        $c = min($recu / (1 + $taux), $recu - ($minimum ?? self::FRAIS_MINIMUM));

        // Au millionième vers le bas, sans l'erreur d'arrondi des flottants (0,051 ÷ 1,02
        // donnait 0,049999… : le client perdait un millionième ; corrigé le 29 sept. 2026).
        return $c > 0 ? floor($c * 1_000_000 + 1e-6) / 1_000_000 : 0.0;
    }

    /** Le portefeuille principal de Tchin, où les TRON sont rapatriés. */
    public static function portefeuille(): ?string
    {
        $a = (string) Setting::get('crypto_tron_address');

        return Tron::adresseValide($a) ? $a : null;
    }

    /** L'adresse fixe du client (créée au premier dépôt). */
    public static function adresseDe(User $u): AdresseCrypto
    {
        if ($a = AdresseCrypto::where('user_id', $u->id)->first()) {
            return $a;
        }
        [$adresse, $pem] = Tron::nouvelleCle();
        try {
            return AdresseCrypto::create(['user_id' => $u->id, 'adresse' => $adresse, 'cle' => Crypt::encryptString($pem)]);
        } catch (UniqueConstraintViolationException) {
            return AdresseCrypto::where('user_id', $u->id)->firstOrFail(); // créée en même temps ailleurs
        }
    }

    /**
     * Ce que le réseau TRON prendra à SON portefeuille pour un virement d'USDT vers son
     * adresse (en TRX, s'il n'a pas d'énergie à lui) : ≈ 6,4 si l'adresse a déjà reçu
     * de l'USDT (il y reste : pas de renvoi), ≈ 13 sinon. Affiché avant le dépôt.
     */
    public static function reseauUsdt(User $u): float
    {
        $deja = DepotCrypto::where('user_id', $u->id)->where('devise', 'USDT')->where('statut', 'recu')->exists();

        return round(($deja ? self::ENERGIE_USDT_DEJA : self::ENERGIE_USDT_NEUVE) * self::PRIX_ENERGIE_SUN / Tron::SUN, 1);
    }

    /** Déjà débloquée ? Sinon le premier virement coûte 1,1 TRX de plus au client (pris par le réseau). */
    public static function deblocage(User $u): float
    {
        return AdresseCrypto::where('user_id', $u->id)->whereNotNull('activee_at')->exists() ? 0.0 : self::DEBLOCAGE;
    }

    public static function creer(User $u, float $montant, string $devise = 'TRX'): DepotCrypto
    {
        $devise = self::devise($devise);
        $a = self::adresseDe($u);
        $taux = self::tauxDepot($u, $devise);
        $montant = round($montant, 6);
        $frais = self::frais($montant, $taux, self::fraisMinimum($u, $devise));

        // Une seule demande en cours par client : l'écran ouvert est la bonne.
        DepotCrypto::where('user_id', $u->id)->where('statut', 'attente')->update(['statut' => 'remplace']);

        return DepotCrypto::create([
            'jeton'      => (string) Str::uuid(),
            'user_id'    => $u->id,
            'devise'     => $devise,
            'adresse'    => $a->adresse,
            'cle'        => null,
            'montant'    => $montant,
            'taux_frais' => $taux,
            'frais'      => $frais,
            'total'      => round($montant + $frais, 6),
            'statut'     => 'attente',
            'expire_at'  => now()->addMinutes(self::VALIDITE_MINUTES),
        ]);
    }

    /** Une passe : lire, créditer, rapatrier. Renvoie le nombre de virements crédités. */
    /**
     * La passe rapide (17 oct. 2026, toutes les 3 s) : seulement les adresses où un client
     * attend son dépôt (moins de 30 min) ou un paiement marchand. Le dépôt est crédité
     * moins de 15 s après son arrivée, même si le client a fermé la fenêtre.
     */
    public static function surveillerAttendus(): int
    {
        $adresses = DepotCrypto::where('statut', 'attente')->whereIn('devise', ['TRX', 'USDT'])
            ->where('created_at', '>=', now()->subMinutes(30))->pluck('adresse')
            ->merge(PaiementsCrypto::adressesAttendues())->unique()->values();
        $n = 0;
        foreach (AdresseCrypto::whereIn('adresse', $adresses)->get() as $a) {
            try {
                $n += self::verifierAdresse($a, true);
            } catch (\Throwable $e) {
                Log::warning('Passe rapide '.$a->adresse.' : '.$e->getMessage());
            }
        }

        return $n;
    }

    public static function surveiller(): int
    {
        $credites = 0;
        // De près : les clients qui ont demandé un dépôt ces dernières 24 h, ou dont
        // un crédit attend son renvoi. Toutes les 30 minutes : toutes les adresses
        // (un client peut envoyer n'importe quand sur son adresse fixe).
        $tout = Cache::add('crypto_tour_complet', 1, now()->addMinutes(30));
        // Les marchands qui attendent un paiement en crypto (2 oct. 2026) : regardés de près, crédit au premier bloc.
        PaiementsCrypto::expirer();
        $paiements = PaiementsCrypto::adressesAttendues();
        $adresses = AdresseCrypto::query()
            ->unless($tout, fn ($q) => $q->where(fn ($q) => $q
                ->whereIn('user_id', DepotCrypto::where('created_at', '>=', now()->subHours(self::SURVEILLANCE_HEURES))->select('user_id'))
                ->orWhere('a_rapatrier', true)
                ->orWhereIn('adresse', $paiements)))
            ->get();
        // Le client attend devant son écran : crédit dès le premier bloc.
        $attendues = DepotCrypto::where('statut', 'attente')->whereIn('devise', ['TRX', 'USDT'])
            ->where('created_at', '>=', now()->subHours(self::SURVEILLANCE_HEURES))->pluck('adresse')
            ->merge($paiements)->flip();

        foreach ($adresses as $a) {
            try {
                $credites += self::verifierAdresse($a, isset($attendues[$a->adresse]));
                $a->refresh();
                // Renvoi vers le principal (pas deux fois de suite : le solde confirmé
                // ne montre un renvoi qu'une minute plus tard ; pas tant qu'un crédit
                // rapide n'est pas solidifié : le solde confirmé ne le montre pas encore).
                if ($a->a_rapatrier && (! $a->rapatrie_at || $a->rapatrie_at->lt(now()->subMinutes(3)))
                    && ! DepotCrypto::where('adresse', $a->adresse)->where('devise', 'TRX')->where('statut', 'recu')->whereNull('definitif_at')->exists()
                    && self::moment($a)) {
                    $sun = Tron::soldeConfirme($a->adresse);
                    if ($sun !== null) {
                        $sun > 0 ? self::rapatrier($a, $sun) : $a->update(['a_rapatrier' => false]);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Adresse crypto '.$a->adresse.' : '.$e->getMessage());
            }
        }

        // Un crédit rapide se solidifie en ≈ 1 min : au-delà, l'équipe regarde (ses sorties restent bloquées).
        foreach (DepotCrypto::where('statut', 'recu')->whereIn('devise', ['TRX', 'USDT'])->whereNull('definitif_at')
            ->where('recu_at', '<', now()->subMinutes(self::CONFIRMATION_ALERTE_MINUTES))->get() as $d) {
            if (Cache::add('crypto_non_definitif_'.$d->id, 1, now()->addDay())) {
                Log::warning('Dépôt crypto crédité vite, pas encore définitif : #'.$d->id.' '.$d->txid);
                app(NotificationEquipe::class)->alerte('🚨 Dépôt '.$d->devise.' #'.$d->id.' (compte #'.$d->user_id.', '.rtrim(rtrim((string) $d->credite, '0'), '.').' '.$d->devise
                    .') crédité dès son premier bloc mais toujours pas définitif après '.self::CONFIRMATION_ALERTE_MINUTES.' min. Ses sorties restent bloquées. Transaction : https://tronscan.org/#/transaction/'.$d->txid);
            }
        }

        // Une demande non payée en 24 h expire (l'adresse, elle, reste au client).
        DepotCrypto::where('statut', 'attente')->where('created_at', '<', now()->subHours(self::SURVEILLANCE_HEURES))
            ->update(['statut' => 'expire']);

        return $credites;
    }

    /**
     * Les virements reçus par cette adresse (TRX, puis USDT) : chaque nouveau est
     * crédité. Confirmés (solidifiés) : crédités définitifs, et les crédits rapides
     * qu'on y retrouve deviennent définitifs. Avec $rapide (le client attend) :
     * aussi ceux déjà dans un bloc mais pas encore solidifiés, crédités « en
     * confirmation ».
     */
    public static function verifierAdresse(AdresseCrypto $a, bool $rapide = false): int
    {
        $n = 0;
        $enConfirmation = DepotCrypto::where('adresse', $a->adresse)->where('statut', 'recu')->whereNull('definitif_at')->pluck('txid')->filter()->flip();
        $definitif = function (string $txid) use (&$enConfirmation) {
            if (isset($enConfirmation[$txid])) {
                DepotCrypto::where('txid', $txid)->whereNull('definitif_at')->update(['definitif_at' => now()]);
                unset($enConfirmation[$txid]);
            }
        };
        $recus = Tron::recus($a->adresse);
        if ($recus !== null) { // réseau muet : on réessaiera
            if ($recus && ! $a->activee_at) {
                $a->update(['activee_at' => now()]); // elle a reçu des TRX : débloquée
            }
            foreach (array_reverse($recus) as [$txid, $sun, $de]) { // du plus ancien au plus récent
                $definitif($txid);
                if ($sun < self::SEUIL_SUN || DepotCrypto::where('txid', $txid)->exists()) {
                    continue;
                }
                self::crediterVirement($a, $txid, $sun, $de) && $n++;
            }
        }
        // L'USDT (TRC-20) : le contrat officiel seulement ; la poussière (moins de 1 USDT,
        // souvent de l'« empoisonnement d'adresse ») est ignorée.
        $jetons = Tron::recusJeton($a->adresse);
        if ($jetons !== null) {
            $seuil = (int) round(self::DEVISES['USDT']['seuil'] * Tron::USDT_UNITE);
            foreach (array_reverse($jetons) as [$txid, $unites, $de]) {
                $definitif($txid);
                if ($unites < $seuil || DepotCrypto::where('txid', $txid)->exists()) {
                    continue;
                }
                self::crediterJeton($a, $txid, $unites, $de) && $n++;
            }
        }
        if ($recus !== null || $jetons !== null) {
            $a->update(['verifiee_at' => now()]);
        }
        if ($rapide) {
            foreach (array_reverse(Tron::recus($a->adresse, false) ?? []) as [$txid, $sun, $de]) {
                if ($sun >= self::SEUIL_SUN && ! DepotCrypto::where('txid', $txid)->exists()) {
                    self::crediterVirement($a, $txid, $sun, $de, false) && $n++;
                }
            }
            $seuil = (int) round(self::DEVISES['USDT']['seuil'] * Tron::USDT_UNITE);
            foreach (array_reverse(Tron::recusJeton($a->adresse, Tron::USDT, false) ?? []) as [$txid, $unites, $de]) {
                if ($unites >= $seuil && ! DepotCrypto::where('txid', $txid)->exists()) {
                    self::crediterJeton($a, $txid, $unites, $de, false) && $n++;
                }
            }
        }

        return $n;
    }

    /** Crédité mais pas encore définitif sur le réseau (crédit rapide) : ne peut pas encore sortir de Tchin. */
    public static function enConfirmation(int $userId, string $devise = 'TRX'): float
    {
        return round((float) DepotCrypto::where('user_id', $userId)->where('devise', $devise)->where('statut', 'recu')
            ->whereNull('definitif_at')->sum('credite'), 6);
    }

    /** Un virement de TRX reçu (en sun) ; $definitif = false : crédit rapide, pas encore solidifié. */
    public static function crediterVirement(AdresseCrypto $adresse, string $txid, int $sun, ?string $expediteur, bool $definitif = true): bool
    {
        return self::crediter($adresse, 'TRX', $txid, round($sun / Tron::SUN, 6), $expediteur, $definitif);
    }

    /** Un virement d'USDT (TRC-20) reçu (en unités, 6 décimales). */
    public static function crediterJeton(AdresseCrypto $adresse, string $txid, int $unites, ?string $expediteur, bool $definitif = true): bool
    {
        return self::crediter($adresse, 'USDT', $txid, round($unites / Tron::USDT_UNITE, 6), $expediteur, $definitif);
    }

    /**
     * Crédite UN virement (txid) : une fois, jamais deux (verrou sur l'adresse,
     * txid unique dans depots_crypto, provider_token unique au relevé).
     */
    private static function crediter(AdresseCrypto $adresse, string $devise, string $txid, float $recu, ?string $expediteur, bool $definitif = true): bool
    {
        $fait = DB::transaction(function () use ($adresse, $devise, $txid, $recu, $expediteur, $definitif) {
            $a = AdresseCrypto::whereKey($adresse->id)->lockForUpdate()->first();
            if (DepotCrypto::where('txid', $txid)->exists()) {
                return null;
            }
            $u = User::whereKey($a->user_id)->lockForUpdate()->first();
            [$credite, $tx] = self::enregistrerCredit($u, $devise, $a->adresse, $txid, $recu, $expediteur, $definitif);
            // Les TRX partent ensuite vers le principal ; l'USDT reste sur l'adresse
            // (et ne la débloque pas : seul un virement de TRX le fait).
            if ($devise === 'TRX') {
                $a->update(['activee_at' => $a->activee_at ?? now(), 'a_rapatrier' => true, 'a_rapatrier_depuis' => $a->a_rapatrier_depuis ?? now()]);
            }

            return [$u, $credite, $tx];
        });

        if (! $fait) {
            return false;
        }
        self::apresCredit(...$fait);

        return true;
    }

    /**
     * Le crédit lui-même, DANS une transaction SQL, le compte (et son adresse)
     * verrouillés par l'appelant : la demande en cours dans CETTE crypto, les
     * frais, le solde, la ligne scellée du relevé, la demande close (ou créée).
     * Commun aux quatre cryptos (TRX, USDT ici ; BNB, SOL : DepotsChaines).
     *
     * @return array{0: float, 1: Transaction}
     */
    public static function enregistrerCredit(User $u, string $devise, string $adresse, string $txid, float $recu, ?string $expediteur, bool $definitif = true): array
    {
        $devise = self::devise($devise);
        // Un client qui paie une commande du marchand (2 oct. 2026) : exactement le montant attendu.
        if ($p = PaiementsCrypto::correspondance($u, $devise, $recu)) {
            return PaiementsCrypto::encaisser($p, $u, $adresse, $txid, $recu, $expediteur, $definitif);
        }
        $p = self::DEVISES[$devise];
        $d = DepotCrypto::where('user_id', $u->id)->where('adresse', $adresse)->where('statut', 'attente')
            ->where('devise', $devise)->latest('id')->lockForUpdate()->first();
        $taux = $d ? (float) $d->taux_frais : self::tauxDepot($u, $devise);
        $credite = self::crediteDepuis($recu, $taux, self::fraisMinimum($u, $devise));
        $frais = round($recu - $credite, 6);

        $u->{$p['colonne']} = round((float) $u->{$p['colonne']} + $credite, 6);
        $u->save();

        $xof = (float) (self::xofPar($devise) ?? 0);
        // Au relevé : sans les avis automatiques (en FCFA) — l'avis part dans la crypto, après.
        $tx = Transaction::withoutEvents(fn () => Transaction::create([
            'user_id'        => $u->id,
            'type'           => 'deposit',
            'country'        => $u->country,
            'method'         => $p['methode'],
            'method_name'    => $p['nom'],
            'amount'         => (int) round($recu * $xof),
            'fee'            => (int) round($frais * $xof),
            'net'            => (int) round($credite * $xof),
            'status'         => 'completed',
            'env'            => 'live',
            'provider_token' => $p['prefixe'].$txid,
            'credited'       => true,
            'source'         => 'crypto',
            'crypto_montant' => $credite,
            'crypto_devise'  => $devise,
        ]));
        \App\Support\Sceau::sceller($tx->id);

        $valeurs = [
            'recu' => $recu, 'credite' => $credite, 'statut' => 'recu',
            'txid' => $txid, 'expediteur' => $expediteur ? mb_substr($expediteur, 0, 64) : null, 'recu_at' => now(),
            'definitif_at' => $definitif ? now() : null,
        ];
        if ($d) {
            $d->update($valeurs);
        } else {
            DepotCrypto::create($valeurs + [
                'jeton' => (string) Str::uuid(), 'user_id' => $u->id, 'devise' => $devise, 'adresse' => $adresse,
                'cle' => null, 'montant' => $credite, 'taux_frais' => $taux, 'frais' => $frais, 'total' => $recu, 'expire_at' => now(),
            ]);
        }

        return [$credite, $tx];
    }

    /** Après le crédit (hors transaction SQL) : l'avis dans la crypto, puis cashback et e-mail. */
    public static function apresCredit(User $u, float $credite, Transaction $tx): void
    {
        if ($tx->type === 'payment') {
            PaiementsCrypto::apres($tx); // le paiement d'une commande : son avis, le webhook

            return;
        }
        $devise = (string) $tx->crypto_devise;
        try {
            $texte = rtrim(rtrim(number_format($credite, 6, ',', "\u{202F}"), '0'), ',')."\u{00A0}".$devise.' crédités sur votre solde crypto.';
            $titre = match ($devise) {
                'USDT'  => 'Dépôt d’USDT reçu',
                'BNB'   => 'Dépôt de BNB reçu',
                'SOL'   => 'Dépôt de SOL reçu',
                default => 'Dépôt de TRON reçu',
            };
            Avis::envoyer($u, new Avis('recharge', $titre, $texte, null, '+', route('dashboard')));
        } catch (\Throwable $e) {
            Log::warning('Avis dépôt crypto : '.$e->getMessage());
        }
        // 1 % en Tchin sur la carte cadeau, puis l'e-mail « Dépôt réussi » (29 sept. 2026).
        Cashbacks::apresDepot($tx);
    }

    /**
     * À la demande (la fenêtre du client, et la page ouverte dans son
     * portefeuille) : crédite dès le premier bloc (crédit rapide), sans attendre
     * la tâche planifiée ; sinon dit si un paiement est déjà vu sur le réseau
     * (« detecte »). Une vérification au plus toutes les 4 secondes par demande.
     */
    public static function verifier(DepotCrypto $d): string
    {
        if ($d->statut !== 'attente') {
            return $d->statut;
        }
        $vu = 'crypto_vu_'.$d->id;
        if (! Cache::add('crypto_verifie_'.$d->id, 1, 4)) {
            return Cache::has($vu) ? 'detecte' : 'attente';
        }
        try {
            if ($a = AdresseCrypto::where('adresse', $d->adresse)->first()) {
                self::verifierAdresse($a, true);
            }
            $d->refresh();
            if ($d->statut !== 'attente') {
                return $d->statut;
            }
            if (! Cache::has($vu)) {
                $enRoute = $d->devise === 'USDT'
                    ? array_filter(Tron::recusJeton($d->adresse, Tron::USDT, false) ?? [], fn ($r) => $r[1] >= self::DEVISES['USDT']['seuil'] * Tron::USDT_UNITE)
                    : array_filter(Tron::recus($d->adresse, false) ?? [], fn ($r) => $r[1] >= self::SEUIL_SUN);
                if ($enRoute) {
                    Cache::put($vu, 1, now()->addMinutes(10));
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Vérification dépôt crypto '.$d->jeton.' : '.$e->getMessage());
        }

        return Cache::has($vu) ? 'detecte' : 'attente';
    }

    /**
     * Le bon moment pour renvoyer vers le principal ? Quand l'adresse a un envoi
     * GRATUIT ; sans attendre si un retrait manque de fonds ; au plus tard 24 h
     * après le premier dépôt en attente.
     */
    private static function moment(AdresseCrypto $a): bool
    {
        if (RetraitsCrypto::besoinLiquidite()) {
            return true;
        }
        if ($a->a_rapatrier_depuis && $a->a_rapatrier_depuis->lt(now()->subDay())) {
            return true;
        }
        // La bande passante se regarde au plus toutes les 10 minutes par adresse.
        if (! Cache::add('bp_regardee_'.$a->id, 1, now()->addMinutes(10))) {
            return false;
        }
        $bp = Tron::bandePassanteLibre($a->adresse);

        return $bp !== null && $bp >= self::BANDE_PASSANTE_ENVOI;
    }

    /** Tout ce qui est sur l'adresse part vers le portefeuille principal. */
    public static function rapatrier(AdresseCrypto $a, int $sun): bool
    {
        $vers = self::portefeuille();
        if (! $vers || $sun <= 0 || $vers === $a->adresse) {
            return false;
        }
        $pem = Crypt::decryptString(AdresseCrypto::whereKey($a->id)->value('cle'));

        // Envoi gratuit : tout. Sinon : tout moins les frais exacts du réseau (plus de
        // petit reste sur l'adresse), puis 0,3 TRX de marge, puis 1,5 TRX (un
        // principal jamais crédité coûte 1,1 TRX d'activation).
        $gratuit = (Tron::bandePassanteLibre($a->adresse) ?? 0) >= self::BANDE_PASSANTE_ENVOI;
        $essais = $gratuit ? [$sun, $sun - Tron::FRAIS_ENVOI_SUN, $sun - 300_000, $sun - 1_500_000]
            : [$sun - Tron::FRAIS_ENVOI_SUN, $sun - 300_000, $sun - 1_500_000];
        foreach ($essais as $montant) {
            if ($montant <= 0) {
                continue;
            }
            $tx = Tron::preparerVirement($a->adresse, $vers, $montant);
            if (! $tx) {
                continue;
            }
            // v = 0 ou 1 : le nœud dit lequel est le bon (SIGERROR sinon).
            foreach ([0, 1] as $v) {
                [$ok, $code, $message] = Tron::diffuser($tx, Tron::signer($tx['raw_data_hex'], $pem, $v));
                if ($ok) {
                    $a->update([
                        'rapatrie'      => round((float) $a->rapatrie + $montant / Tron::SUN, 6),
                        'rapatrie_txid' => $tx['txID'],
                        'rapatrie_at'   => now(),
                        'a_rapatrier'   => false,
                        'a_rapatrier_depuis' => null,
                    ]);

                    return true;
                }
                if ($code !== 'SIGERROR') {
                    break; // pas une question de signature : essayer avec la marge
                }
            }
            Log::info('Rapatriement '.$a->adresse.' ('.$montant.' sun) : '.$code.' '.$message);
        }
        $a->update(['rapatrie_at' => now()]); // on réessaiera dans 3 minutes

        return false;
    }
}
