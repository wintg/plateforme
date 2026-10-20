<?php

namespace App\Services;

use App\Models\AdresseCrypto;
use App\Models\DepotCrypto;
use App\Models\PaiementCrypto;
use App\Models\PaymentLink;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\Avis;
use App\Support\Sceau;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Le paiement d'un marchand en crypto (2 oct. 2026) : par l'API (avec ou sans redirection)
 * et sur la page de paiement /pay.
 *
 *  - Le client paie une commande en USDT (TRC-20), TRON, BNB ou SOL. Il envoie un montant
 *    UNIQUE (le prix converti au cours du moment + quelques millionièmes qui le distinguent
 *    des autres paiements en cours) sur l'ADRESSE FIXE du marchand pour cette crypto — celle
 *    de ses dépôts. Aucune adresse neuve à financer, rien de plus à renvoyer.
 *  - Quand un virement arrive sur cette adresse, DepotsCrypto::enregistrerCredit demande
 *    d'abord ici : un paiement en attente avec EXACTEMENT ce montant ? Alors c'est ce paiement
 *    (encaisser) : la crypto va au SOLDE CRYPTO du marchand (choix de l'utilisateur), frais
 *    Tchin du dépôt crypto (2 %) pris dedans, ou ajoutés au prix si l'application les met à la
 *    charge du client ; une transaction « payment » scellée au relevé, liée au lien de paiement,
 *    et le webhook habituel. Sinon c'est un dépôt ordinaire (le marchand ne perd rien).
 *  - Valable 60 minutes (le cours bouge) ; un virement arrivé jusqu'à 24 h après le paie encore.
 *  - Sandbox : rien ne part sur un réseau ; « simuler » marque le paiement réussi (aucun solde
 *    crédité) et envoie le webhook de test.
 */
class PaiementsCrypto
{
    public const VALIDITE_MINUTES = 60;

    public const RETARD_HEURES = 24;

    // GRAM (réseau TON) accepté depuis le 18 oct. 2026 : adresse principale + commentaire du marchand (DepotsTon).
    public const DEVISES = ['USDT', 'TRX', 'BNB', 'SOL', 'GRAM'];

    /** Le lien accepte-t-il la crypto (page de paiement, API) ? */
    public static function accepte(PaymentLink $l): bool
    {
        return in_array((string) $l->payment_methods, ['crypto', 'both'], true);
    }

    /** Les cryptos ouvertes à l'encaissement (moyens en base, dépôt ouvert). */
    public static function ouvertes(): array
    {
        return array_values(array_filter(self::DEVISES, fn ($d) => DepotsCrypto::ouvert($d)));
    }

    /** Les décimales du prix : 2 pour USDT et TRX (lisible), 6 pour BNB et SOL. */
    protected static function decimales(string $devise): int
    {
        return in_array($devise, ['USDT', 'TRX'], true) ? 2 : 6;
    }

    protected static function plafondHaut(float $x, int $dec): float
    {
        $f = 10 ** $dec;

        return round(ceil(round($x * $f, 6)) / $f, $dec);
    }

    /**
     * Le prix dans chaque crypto ouverte, pour ce montant en F CFA (sans la marque unique, qui
     * s'ajoute à la création) : [code, nom, reseau, logo, montant, minimum, possible].
     */
    public static function offre(PaymentLink $l, ?int $xof = null): array
    {
        $xof = $xof ?: (int) $l->amount;
        $out = [];
        foreach (self::ouvertes() as $d) {
            $cours = (float) (DepotsCrypto::xofPar($d) ?? 0);
            if ($cours <= 0 || $xof <= 0) {
                continue;
            }
            [$montant] = self::calcul($l, $d, $xof, $cours);
            $min = DepotsCrypto::minimum($d);
            $out[] = [
                'code'     => $d,
                'name'     => DepotsCrypto::DEVISES[$d]['nom'],
                'network'  => ['USDT' => 'TRON (TRC-20)', 'TRX' => 'TRON', 'BNB' => 'BNB Smart Chain', 'SOL' => 'Solana'][$d],
                'logo'     => DepotsCrypto::logo($d),
                'amount'   => $montant,
                'minimum'  => $min,
                'possible' => $montant >= $min,
            ];
        }

        return $out;
    }

    /** [montant envoyé (sans la marque), frais, crédité au marchand, taux] pour ce prix en F CFA. */
    protected static function calcul(PaymentLink $l, string $devise, int $xof, float $cours): array
    {
        $taux = DepotsCrypto::tauxFrais($l->user, $devise);
        $dec = self::decimales($devise);
        $base = self::plafondHaut($xof / $cours, $dec);
        // 18 oct. 2026 (demandé) : sur les liens du tableau de bord, le client paie toujours les frais crypto ; l API garde son réglage.
        $fraisClient = $l->fees_on_customer || ! $l->api_app_id;
        if ($fraisClient) {
            // Le client paie le prix + les frais ; le marchand reçoit le prix.
            $montant = self::plafondHaut($base * (1 + $taux), $dec);
            $frais = round($montant - $base, 6);
        } else {
            $montant = $base;
            $frais = round($base * $taux, 6);
        }
        // La réduction du jour (19 oct. 2026, Promo) : si la crypto est le moyen tiré, le client envoie
        // 0,25 % de moins, pris sur les frais de Tchin ; le marchand reçoit la même chose.
        $remiseXof = Promo::pour(Promo::moyenDuLien($l), 'crypto', (int) round($montant * $cours), (int) round($frais * $cours), $l->isSandbox());
        if ($remiseXof > 0) {
            $ru = floor($remiseXof / $cours * (10 ** $dec)) / (10 ** $dec);
            $montant = round($montant - $ru, 6);
            $frais = round($frais - $ru, 6);
        }
        $credite = round($montant - $frais, 6);
        // L'activation d'une adresse TRON neuve (1,1 TRX, la toute première réception du marchand) : le
        // réseau la prend au portefeuille du client EN PLUS. Frais à la charge du marchand : le client
        // envoie 1,1 TRX de moins, le marchand la paie (19 oct. 2026, demandé).
        if ($devise === 'TRX' && ! $fraisClient && ! $l->isSandbox() && DepotsCrypto::deblocage($l->user) > 0) {
            $montant = round($montant - DepotsCrypto::DEBLOCAGE, 6);
            $credite = round($credite - DepotsCrypto::DEBLOCAGE, 6);
        }

        return [$montant, $frais, $credite, $taux, $remiseXof];
    }

    /** L'adresse fixe du marchand pour cette crypto (créée si besoin). */
    protected static function adresse(User $u, string $devise): string
    {
        if ($devise === 'GRAM') {
            // Une seule adresse (le principal) : c'est le commentaire du marchand qui dit à qui va l'argent.
            $p = DepotsTon::principal();
            if (! $p) {
                throw new \DomainException('GRAM est momentanément indisponible.');
            }

            return $p;
        }

        return in_array($devise, ['USDT', 'TRX'], true)
            ? DepotsCrypto::adresseDe($u)->adresse
            : DepotsChaines::adresseDe($u, DepotsChaines::DEVISES[$devise])->adresse;
    }

    /**
     * Le paiement en crypto de cette commande (le même s'il en existe déjà un, valable, dans
     * cette crypto ; un autre en attente pour la même commande est remplacé). Lève \DomainException.
     */
    public static function creer(PaymentLink $l, string $devise, ?int $xof = null): PaiementCrypto
    {
        $devise = strtoupper($devise);
        if (! $l->active) {
            throw new \DomainException('Ce paiement n’est plus actif.');
        }
        if (! self::accepte($l)) {
            throw new \DomainException('Ce paiement n’accepte pas la crypto.');
        }
        if (! in_array($devise, self::ouvertes(), true)) {
            throw new \DomainException('Crypto indisponible : '.$devise.'.');
        }
        $xof = $l->is_fixed ? (int) $l->amount : (int) $xof;
        if ($xof < 100) {
            throw new \DomainException('Montant minimum : 100 F CFA.');
        }
        if (Transaction::where('payment_link_id', $l->id)->where('status', 'completed')->exists() && $l->is_fixed) {
            throw new \DomainException('Cette commande est déjà payée.');
        }
        $deja = PaiementCrypto::where('payment_link_id', $l->id)->where('devise', $devise)->where('statut', 'attente')
            ->where('montant_xof', $xof)->where('expire_at', '>', now()->addMinutes(5))->latest('id')->first();
        if ($deja) {
            return $deja;
        }
        $cours = (float) (DepotsCrypto::xofPar($devise) ?? 0);
        if ($cours <= 0) {
            throw new \DomainException('Le cours de '.$devise.' est indisponible. Réessayez dans un instant.');
        }
        [$base, $frais, $credite, $taux, $remiseXof] = self::calcul($l, $devise, $xof, $cours);
        if ($base < DepotsCrypto::minimum($devise)) {
            throw new \DomainException('Montant trop petit pour payer en '.$devise.' (minimum '.DepotsCrypto::minimum($devise).' '.$devise.').');
        }
        $u = $l->user;
        $sandbox = $l->isSandbox();
        $adresse = self::adresse($u, $devise);

        // La marque unique : le plus petit nombre de millionièmes qui n'est pris par aucun autre
        // paiement en attente (ou payable en retard) de ce marchand dans cette crypto.
        $verrou = Cache::lock('paiement_crypto_'.$u->id.'_'.$devise, 10);
        $verrou->block(5);
        try {
            PaiementCrypto::where('payment_link_id', $l->id)->where('statut', 'attente')->update(['statut' => 'remplace']);
            $pris = PaiementCrypto::where('user_id', $u->id)->where('devise', $devise)->where('env', $sandbox ? 'sandbox' : 'live')
                ->whereIn('statut', ['attente', 'expire'])->where('created_at', '>=', now()->subHours(self::RETARD_HEURES))
                ->pluck('montant')->map(fn ($m) => (int) round((float) $m * 1_000_000))->flip();
            $k = 1;
            while ($k < 100_000 && isset($pris[(int) round(($base + $k / 1_000_000) * 1_000_000)])) {
                $k++;
            }
            $montant = round($base + $k / 1_000_000, 6);

            $p = PaiementCrypto::create([
                'jeton' => (string) Str::uuid(), 'payment_link_id' => $l->id, 'user_id' => $u->id, 'devise' => $devise,
                'adresse' => $adresse, 'montant_xof' => $xof, 'montant' => $montant, 'taux_frais' => $taux,
                // La marque reste au marchand.
                'frais' => $frais, 'credite' => round($credite + $k / 1_000_000, 6), 'frais_client' => (bool) $l->fees_on_customer,
                'cours' => $cours, 'env' => $sandbox ? 'sandbox' : 'live', 'statut' => 'attente',
                'expire_at' => now()->addMinutes(self::VALIDITE_MINUTES),
            ]);
            Promo::noter($l->id, 'cryptopay_'.$p->jeton, (int) $remiseXof, null, $sandbox);

            return $p;
        } finally {
            $verrou->release();
        }
    }

    /** Le paiement en attente que ce virement règle : EXACTEMENT son montant, envoyé à temps. */
    public static function correspondance(User $u, string $devise, float $recu): ?PaiementCrypto
    {
        return PaiementCrypto::where('user_id', $u->id)->where('devise', $devise)->where('env', 'live')
            ->whereIn('statut', ['attente', 'expire'])->where('created_at', '>=', now()->subHours(self::RETARD_HEURES))
            ->where('montant', round($recu, 6))->orderBy('id')->lockForUpdate()->first();
    }

    /**
     * Le virement règle ce paiement : DANS la transaction SQL de DepotsCrypto::enregistrerCredit
     * (compte verrouillé). Crédit au solde crypto du marchand, relevé scellé (type « payment », lié
     * à la commande), trace du virement (txid unique dans depots_crypto : jamais deux fois).
     *
     * @return array{0: float, 1: Transaction}
     */
    public static function encaisser(PaiementCrypto $p, User $u, string $adresse, string $txid, float $recu, ?string $expediteur, bool $definitif): array
    {
        $d = DepotsCrypto::DEVISES[$p->devise];
        $credite = round((float) $p->credite, 6);
        $u->{$d['colonne']} = round((float) $u->{$d['colonne']} + $credite, 6);
        $u->save();
        $cours = (float) ($p->cours ?: (DepotsCrypto::xofPar($p->devise) ?? 0));
        $tx = Transaction::withoutEvents(fn () => Transaction::create([
            'user_id'         => $u->id,
            'payment_link_id' => $p->payment_link_id,
            'type'            => 'payment',
            'country'         => $u->country,
            'method'          => $d['methode'],
            'method_name'     => $d['nom'],
            'amount'          => $p->frais_client ? (int) round($recu * $cours) : (int) $p->montant_xof,
            'fee'             => (int) round((float) $p->frais * $cours),
            'net'             => (int) round($credite * $cours),
            'status'          => 'completed',
            'env'             => 'live',
            'provider_token'  => 'cryptopay_'.$p->jeton,
            'credited'        => true,
            'source'          => 'crypto',
            'crypto_montant'  => $credite,
            'crypto_devise'   => $p->devise,
        ]));
        Sceau::sceller($tx->id);
        DepotCrypto::create([
            'jeton' => (string) Str::uuid(), 'user_id' => $u->id, 'devise' => $p->devise, 'adresse' => $adresse, 'cle' => null,
            'montant' => $credite, 'taux_frais' => $p->taux_frais, 'frais' => round($recu - $credite, 6), 'total' => $recu,
            'recu' => $recu, 'credite' => $credite, 'statut' => 'recu', 'txid' => $txid,
            'expediteur' => $expediteur ? mb_substr($expediteur, 0, 64) : null, 'recu_at' => now(),
            'definitif_at' => $definitif ? now() : null, 'expire_at' => now(),
        ]);
        $p->update(['statut' => 'paye', 'txid' => $txid, 'expediteur' => $expediteur ? mb_substr($expediteur, 0, 64) : null,
            'transaction_id' => $tx->id, 'paye_at' => now()]);
        return [$credite, $tx];
    }

    /** Après le crédit (hors transaction SQL) : l'avis au marchand, le webhook. */
    public static function apres(Transaction $tx): void
    {
        try {
            $texte = rtrim(rtrim(number_format((float) $tx->crypto_montant, 6, ',', "\u{202F}"), '0'), ',')."\u{00A0}".$tx->crypto_devise
                .' reçus pour « '.mb_substr((string) ($tx->paymentLink?->title ?: 'Paiement'), 0, 60).' ».';
            Avis::envoyer($tx->user, new Avis('encaissement', 'Paiement en crypto reçu', $texte, null, '+', route('dashboard')));
        } catch (\Throwable $e) {
            Log::warning('Avis paiement crypto : '.$e->getMessage());
        }
        try {
            Payments::webhook($tx);
        } catch (\Throwable $e) {
            Log::warning('Webhook paiement crypto #'.$tx->id.' : '.$e->getMessage());
        }
        try {
            Subscriptions::settle($tx, 'completed');
        } catch (\Throwable $e) {
            Log::warning('Abonnement paiement crypto #'.$tx->id.' : '.$e->getMessage());
        }
    }

    /**
     * À la demande (la page de paiement, l'API) : regarde l'adresse du marchand tout de suite
     * (au plus toutes les 4 secondes), pour que le paiement passe dès son premier bloc.
     */
    public static function verifier(PaiementCrypto $p): PaiementCrypto
    {
        if ($p->statut !== 'attente' || $p->sandbox() || ! Cache::add('paiement_crypto_verif_'.$p->id, 1, 4)) {
            return $p->fresh();
        }
        try {
            if (in_array($p->devise, ['USDT', 'TRX'], true)) {
                if ($a = AdresseCrypto::where('adresse', $p->adresse)->first()) {
                    DepotsCrypto::verifierAdresse($a, true);
                }
            } else {
                DepotsChaines::verifierAdresseDe($p->adresse);
            }
        } catch (\Throwable $e) {
            Log::warning('Vérification paiement crypto '.$p->jeton.' : '.$e->getMessage());
        }

        return $p->fresh();
    }

    /** Sandbox : le paiement réussi, sans réseau ni argent (webhook de test). */
    public static function simuler(PaiementCrypto $p): PaiementCrypto
    {
        if (! $p->sandbox()) {
            throw new \DomainException('Seulement en mode test.');
        }
        if ($p->statut === 'paye') {
            return $p;
        }
        $d = DepotsCrypto::DEVISES[$p->devise];
        $tx = Transaction::create([
            'user_id' => $p->user_id, 'payment_link_id' => $p->payment_link_id, 'type' => 'payment', 'country' => $p->user?->country,
            'method' => $d['methode'], 'method_name' => $d['nom'], 'amount' => (int) $p->montant_xof, 'fee' => 0, 'net' => (int) $p->montant_xof,
            'status' => 'completed', 'env' => 'sandbox', 'provider_token' => 'cryptotest_'.$p->jeton, 'credited' => false,
            'source' => 'crypto', 'crypto_montant' => (float) $p->credite, 'crypto_devise' => $p->devise,
        ]);
        $p->update(['statut' => 'paye', 'txid' => 'test_'.$p->jeton, 'transaction_id' => $tx->id, 'paye_at' => now()]);
        try {
            Payments::webhook($tx);
        } catch (\Throwable $e) {
            Log::warning('Webhook test crypto : '.$e->getMessage());
        }
        Subscriptions::settle($tx, 'completed');

        return $p->fresh();
    }

    /** Chaque minute : un paiement non réglé à temps expire (un virement en retard le paie encore). */
    public static function expirer(): int
    {
        return PaiementCrypto::where('statut', 'attente')->where('expire_at', '<', now())->update(['statut' => 'expire']);
    }

    /** Les adresses de marchands à regarder de près (paiements en attente). */
    public static function adressesAttendues(): array
    {
        return PaiementCrypto::where('env', 'live')->whereIn('statut', ['attente', 'expire'])->where('devise', '!=', 'GRAM')
            ->where('created_at', '>=', now()->subHours(self::RETARD_HEURES))->pluck('adresse')->unique()->values()->all();
    }

    /** Ce que la page et l'API montrent. */
    public static function etat(PaiementCrypto $p): array
    {
        $statut = match ($p->statut) { 'paye' => 'completed', 'attente' => 'pending', default => 'expired' };
        $lien = in_array($p->devise, ['USDT', 'TRX'], true) ? 'https://tronscan.org/#/transaction/' : ($p->devise === 'BNB' ? 'https://bscscan.com/tx/' : ($p->devise === 'GRAM' ? 'https://tonviewer.com/transaction/' : 'https://solscan.io/tx/'));
        $memo = $p->devise === 'GRAM' ? DepotsTon::memo(User::find($p->user_id)) : null;

        return [
            'payment_id' => $p->jeton,
            'status'     => $statut,
            'currency'   => $p->devise,
            'network'    => ['USDT' => 'TRON (TRC-20)', 'TRX' => 'TRON', 'BNB' => 'BNB Smart Chain', 'SOL' => 'Solana', 'GRAM' => 'TON'][$p->devise],
            'address'    => $p->adresse,
            // GRAM : le commentaire OBLIGATOIRE, et le lien qui ouvre le portefeuille déjà rempli (QR).
            'memo'       => $memo,
            'uri'        => $memo ? DepotsTon::lien($p->adresse, (float) $p->montant, $memo) : null,
            'amount'     => rtrim(rtrim(number_format((float) $p->montant, 6, '.', ''), '0'), '.'),
            'amount_xof' => (int) $p->montant_xof,
            'expires_at' => $p->expire_at?->toIso8601String(),
            'txid'       => $p->statut === 'paye' && ! $p->sandbox() ? $p->txid : null,
            'explorer'   => $p->statut === 'paye' && ! $p->sandbox() && $p->txid && ! str_contains((string) $p->txid, ':') ? $lien.$p->txid : null,
            'transaction_token' => $p->statut === 'paye' ? optional(Transaction::find($p->transaction_id))->provider_token : null,
            'mode'       => $p->sandbox() ? 'test' : 'live',
        ];
    }
}
