<?php

namespace App\Services;

use App\Models\CountryBalance;
use App\Models\PaymentLink;
use App\Models\Subscription;
use App\Models\SubscriptionCharge;
use App\Models\Transaction;
use App\Models\User;
use App\Support\NomUtilisateur;
use App\Support\Pays;
use App\Support\Sceau;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Payer avec son compte Tchin (19 oct. 2026), dans la feuille de paiement de l'API :
 *  1. le client tape son Tchin ID (pseudo@tchin ; ni e-mail ni numéro) ;
 *  2. il se déverrouille avec son Tchin PIN ou sa biométrie ;
 *  3. il choisit LE solde qui paie : un solde Mobile Money (Togo, Bénin, Burkina) ou une crypto.
 * L'argent passe de ce solde au MÊME solde du marchand : Mobile Money Togo → son solde Togo ;
 * TRON → son solde TRON. Pas assez sur ce solde = refusé (rien n'est pris ailleurs).
 * Frais : aucun entre deux comptes Tchin (19 oct. 2026) ; le marchand reçoit exactement le prix. En mode test, rien ne bouge (le PIN est vérifié quand même).
 * Abonnements : le solde choisi sera prélevé à chaque échéance (prelever).
 */
class PaiementsTchin
{
    public const CRYPTOS = ['USDT', 'TRX', 'BNB', 'SOL', 'GRAM'];

    /** Le lien accepte-t-il le paiement par compte Tchin ? (l'application l'a coché) */
    public static function accepte(PaymentLink $l): bool
    {
        // Aussi dans une conversation avec une IA (20 oct. 2026) : le client y paie avec son Tchin ID.
        return $l->kind === 'conversation' || (bool) ($l->api_app_id && $l->apiApp && $l->apiApp->moyen_tchin);
    }

    /** Le compte de ce Tchin ID : « pseudo@tchin » ou « pseudo ». Ni e-mail ni numéro (demandé le 19 oct.). */
    public static function compte(string $saisie): ?User
    {
        $s = mb_strtolower(trim($saisie));
        $domaine = mb_strtolower(NomUtilisateur::DOMAINE);
        if (str_ends_with($s, $domaine)) {
            $s = mb_substr($s, 0, -mb_strlen($domaine));
        }
        if ($s === '' || str_contains($s, '@') || ! preg_match('/^[a-z0-9._-]{2,40}$/', $s)) {
            return null;
        }

        return User::where('username', $s)->first();
    }

    /** Une source valable : un pays actif (« TG ») ou « crypto:USDT »… */
    public static function sourceValide(string $source): bool
    {
        if (str_starts_with($source, 'crypto:')) {
            return in_array(substr($source, 7), self::CRYPTOS, true) && isset(DepotsCrypto::DEVISES[substr($source, 7)]);
        }

        return strlen($source) === 2 && Pays::actif(strtoupper($source));
    }

    /**
     * Ce que coûte ce paiement depuis chaque solde du payeur, et s'il suffit : pour l'écran
     * « Avec quel solde ? » (après le PIN). $remiseMoyen : le moyen tiré par Promo.
     */
    public static function soldes(User $payeur, int $marchandId, int $base, bool $fraisClient, bool $test, ?string $promo): array
    {
        $out = [];
        foreach (Pays::actifs() as $p) {
            $d = self::devis($payeur, $marchandId, $base, $fraisClient, $p['code'], $promo, $test);
            $solde = (int) (CountryBalance::where('user_id', $payeur->id)->where('country', $p['code'])->value('balance') ?? 0);
            $out[] = ['source' => $p['code'], 'type' => 'momo', 'nom' => 'Mobile Money '.($p['code'] === 'BF' ? 'Burkina' : $p['name']),
                'image' => asset('images/country/'.$p['flag']), 'solde' => $solde, 'unite' => 'F',
                'a_payer' => $d['charged'], 'remise' => $d['remise'], 'suffisant' => $test || $solde >= $d['charged']];
        }
        foreach (self::CRYPTOS as $c) {
            if (! isset(DepotsCrypto::DEVISES[$c]) || (float) (DepotsCrypto::xofPar($c) ?? 0) <= 0) {
                continue;
            }
            $d = self::devis($payeur, $marchandId, $base, $fraisClient, 'crypto:'.$c, $promo, $test);
            $solde = (float) User::whereKey($payeur->id)->value(DepotsCrypto::DEVISES[$c]['colonne']);
            $out[] = ['source' => 'crypto:'.$c, 'type' => 'crypto', 'nom' => DepotsCrypto::DEVISES[$c]['nom'], 'image' => DepotsCrypto::logo($c),
                'solde' => $solde, 'unite' => $c, 'a_payer' => $d['unites'], 'a_payer_f' => $d['charged'], 'remise' => $d['remise'],
                'suffisant' => $test || $solde + 1e-9 >= $d['unites']];
        }

        return $out;
    }

    /**
     * Le devis depuis une source : charged (F, frais compris, réduction déduite), fee, net (F),
     * et pour la crypto : unites (à prendre au payeur) et net_unites (pour le marchand).
     */
    public static function devis(User $payeur, int $marchandId, int $base, bool $fraisClient, string $source, ?string $promo, bool $test): array
    {
        // Entre deux comptes Tchin, pas de frais (19 oct. 2026, demandé) : le marchand reçoit le prix. La réduction du
        // jour, si Tchin est le moyen tiré, est offerte par Tchin : le client paie le prix moins 0,25 %.
        $r = Promo::pourTchin($promo, $base, $test);
        $q = ['charged' => $base - $r, 'fee' => 0, 'net' => $base, 'remise' => $r];
        if (str_starts_with($source, 'crypto:')) {
            $xof = (float) DepotsCrypto::xofPar(substr($source, 7));
            $q['unites'] = ceil(($base - $r) / $xof * 1_000_000) / 1_000_000;
            $q['net_unites'] = floor($base / $xof * 1_000_000) / 1_000_000;
        }

        return $q;
    }

    /* ---------- Le déverrouillage : après le PIN, une clé de 10 minutes pour CE lien ---------- */

    public static function cle(User $u, PaymentLink $l): string
    {
        $k = Str::random(40);
        Cache::put('tchin_pay_'.$k, ['u' => $u->id, 'l' => $l->id], now()->addMinutes(10));

        return $k;
    }

    public static function payeurDeCle(?string $k, PaymentLink $l): ?User
    {
        $v = $k ? Cache::get('tchin_pay_'.$k) : null;

        return $v && (int) $v['l'] === $l->id ? User::find($v['u']) : null;
    }

    public static function oublierCle(string $k): void
    {
        Cache::forget('tchin_pay_'.$k);
    }

    /** Payer un lien (paiement unique, ou 1re échéance d'un abonnement) depuis le solde choisi. */
    public static function payer(PaymentLink $l, User $payeur, ?string $email, string $source): Transaction
    {
        if (! $l->active || ! self::accepte($l)) {
            throw new \DomainException('Ce paiement n’accepte pas le compte Tchin.');
        }
        if (! self::sourceValide($source)) {
            throw new \DomainException('Choisissez le solde qui paie.');
        }
        if (Transaction::where('payment_link_id', $l->id)->where('status', 'completed')->exists()) {
            throw new \DomainException('Cette commande est déjà payée.');
        }
        $tx = self::encaisser($l->user_id, $l, $payeur, (int) $l->amount, (bool) $l->fees_on_customer, $source, $l->isSandbox(), $email,
            'Paiement à '.($l->apiApp?->name ?: ($l->user?->business_name ?: 'un marchand')), null, Promo::moyenDuLien($l));
        // Abonnement : ce compte, et ce solde, seront prélevés aux prochaines échéances.
        if ($l->subscription_id && ($sub = Subscription::find($l->subscription_id))) {
            $sub->forceFill(['moyen' => 'tchin', 'payeur_id' => $payeur->id, 'source' => $source, 'consent_at' => now()])->save();
        }

        return $tx;
    }

    /** Une échéance d'abonnement par compte Tchin, prélevée toute seule (Subscriptions::chargeTchin). */
    public static function prelever(Subscription $sub, User $payeur, SubscriptionCharge $ligne): Transaction
    {
        $source = (string) ($sub->source ?: 'combine');
        // Les abonnements d'avant (source « combine », « cfa », « crypto ») : le premier solde qui suffit.
        if (! self::sourceValide($source)) {
            $base = (int) $sub->amount;
            $possibles = collect(self::soldes($payeur, $sub->user_id, $base, (bool) $sub->fees_on_customer, false, null))
                ->filter(fn ($s) => $s['suffisant'] && ($source === 'combine' || ($source === 'cfa') === ($s['type'] === 'momo')))
                ->sortByDesc(fn ($s) => $s['type'] === 'momo' ? $s['solde'] : 0);
            $source = $possibles->first()['source'] ?? ($source === 'crypto' ? 'crypto:USDT' : (Pays::codes()[0] ?? 'TG'));
        }

        return self::encaisser($sub->user_id, null, $payeur, (int) $sub->amount, (bool) $sub->fees_on_customer, $source,
            $sub->env === 'sandbox', $sub->customer_email, 'Abonnement '.$sub->plan_name, $ligne, null);
    }

    protected static function encaisser(int $marchandId, ?PaymentLink $l, User $payeur, int $base, bool $fraisClient, string $source,
        bool $test, ?string $email, string $libelle, ?SubscriptionCharge $ligne, ?string $promo): Transaction
    {
        if ($payeur->id === $marchandId) {
            throw new \DomainException('Vous ne pouvez pas vous payer vous-même.');
        }
        if ($payeur->blocked ?? false) {
            throw new \DomainException('Ce compte Tchin ne peut pas payer pour le moment.');
        }
        if (! $test) {
            if (($payeur->kyc_status ?? 'none') !== 'approved') {
                throw new \DomainException('Votre compte Tchin doit être vérifié pour payer.');
            }
            // Les comptes de démonstration (fredi, samiu) ont des soldes fictifs : ils paient SEULEMENT un autre compte de
            // démonstration (19 oct. 2026, demandé : tester la démo en réel). L'argent fictif ne sort jamais vers un vrai compte.
            $demo = in_array($payeur->id, Sceau::COMPTES_DEMO, true);
            if ($demo && ! in_array($marchandId, Sceau::COMPTES_DEMO, true)) {
                throw new \DomainException('Ce compte est un compte de démonstration : il ne paie que les comptes de démonstration.');
            }
            if (! $demo && ! Sceau::compteSain($payeur->id)) {
                throw new \DomainException('Ce compte Tchin ne peut pas payer pour le moment. Contactez Tchin.');
            }
        }
        $marchand = User::find($marchandId);
        $jeton = 'tch_'.Str::lower(Str::random(20));
        $email = $email ?: $payeur->email;
        $nom = $payeur->business_name ?: ($payeur->tchinId() ?: 'Compte Tchin');
        $q = self::devis($payeur, $marchandId, $base, $fraisClient, $source, $promo, $test);

        // ---------- Un solde Mobile Money (un pays) → le même pays chez le marchand ----------
        if (! str_starts_with($source, 'crypto:')) {
            $pays = strtoupper($source);
            $total = (int) $q['charged'];
            if (! $test) {
                DB::transaction(function () use ($payeur, $pays, $total, $jeton, $libelle, $marchand) {
                    $pris = CountryBalance::where('user_id', $payeur->id)->where('country', $pays)->where('balance', '>=', $total)->decrement('balance', $total);
                    if (! $pris) {
                        throw new \DomainException('Solde Mobile Money '.(Pays::actifs()->firstWhere('code', $pays)['name'] ?? $pays).' insuffisant. Choisissez un autre solde.');
                    }
                    User::whereKey($payeur->id)->decrement('balance', $total);
                    // Comme un envoi entre comptes (EnvoisComptes) : même type, même moyen, scellé.
                    $out = Transaction::withoutEvents(fn () => Transaction::create([
                        'user_id' => $payeur->id, 'type' => 'transfer_out', 'country' => $pays, 'method' => 'user-transfer',
                        'method_name' => $libelle, 'amount' => $total, 'fee' => 0, 'net' => $total,
                        'customer_name' => $marchand?->business_name, 'customer_email' => $marchand?->email,
                        'status' => 'completed', 'env' => 'live', 'provider_token' => $jeton.'_out', 'credited' => true, 'source' => 'tchin-pay',
                    ]));
                    Sceau::sceller($out->id);
                });
            }
            $tx = Payments::initiate([
                'token' => $jeton, 'user_id' => $marchandId, 'payment_link_id' => $l?->id, 'type' => 'payment',
                'country' => $pays, 'method' => 'tchin', 'amount' => (int) $q['net'], 'fee' => (int) $q['fee'], 'net' => (int) $q['net'],
                'name' => $nom, 'email' => $email, 'phone' => $payeur->phone, 'env' => $test ? 'sandbox' : 'live',
            ]);
            if ($ligne) {
                $ligne->update(['transaction_id' => $tx->id]);
            }
            Promo::noter($l?->id, $jeton, (int) $q['remise'], $email, $test);
            Payments::confirm($jeton, 'completed');

            return $tx->fresh();
        }

        // ---------- Une crypto → la même crypto chez le marchand, au cours du jour ----------
        $d = substr($source, 7);
        $info = DepotsCrypto::DEVISES[$d];
        $col = $info['colonne'];
        $unites = (float) $q['unites'];
        $netUnites = (float) $q['net_unites'];
        if ($test) {
            $tx = Transaction::create([
                'user_id' => $marchandId, 'type' => 'payment', 'payment_link_id' => $l?->id, 'country' => $marchand?->country,
                'method' => $info['methode'], 'method_name' => 'Compte Tchin ('.$d.')', 'amount' => (int) $q['net'], 'fee' => (int) $q['fee'],
                'net' => (int) $q['net'], 'status' => 'completed', 'env' => 'sandbox', 'credited' => false, 'crypto_devise' => $d,
                'crypto_montant' => $netUnites, 'customer_name' => $nom, 'customer_email' => $email, 'provider_token' => $jeton, 'source' => 'tchin-pay',
            ]);
        } else {
            $tx = DB::transaction(function () use ($payeur, $marchandId, $col, $unites, $netUnites, $info, $d, $q, $jeton, $libelle, $marchand, $l, $nom, $email) {
                $pris = User::whereKey($payeur->id)->where($col, '>=', $unites)->decrement($col, $unites);
                if (! $pris) {
                    throw new \DomainException('Solde '.$d.' insuffisant. Choisissez un autre solde.');
                }
                User::whereKey($marchandId)->increment($col, $netUnites);
                $commun = ['method' => $info['methode'], 'status' => 'completed', 'env' => 'live', 'credited' => true, 'crypto_devise' => $d];
                $out = Transaction::withoutEvents(fn () => Transaction::create($commun + [
                    'user_id' => $payeur->id, 'type' => 'transfer_out', 'country' => $payeur->country, 'method_name' => $libelle,
                    'amount' => (int) $q['charged'], 'fee' => 0, 'net' => (int) $q['charged'], 'crypto_montant' => $unites,
                    'customer_name' => $marchand?->business_name, 'customer_email' => $marchand?->email,
                    'provider_token' => $jeton.'_out', 'source' => 'tchin-pay',
                ]));
                $in = Transaction::withoutEvents(fn () => Transaction::create($commun + [
                    'user_id' => $marchandId, 'type' => 'payment', 'payment_link_id' => $l?->id, 'country' => $marchand?->country,
                    'method_name' => 'Compte Tchin ('.$d.')', 'amount' => (int) $q['net'], 'fee' => (int) $q['fee'], 'net' => (int) $q['net'],
                    'crypto_montant' => $netUnites, 'customer_name' => $nom, 'customer_email' => $email, 'customer_phone' => $payeur->phone,
                    'provider_token' => $jeton, 'source' => 'tchin-pay',
                ]));
                Sceau::sceller($out->id);
                Sceau::sceller($in->id);

                return $in;
            });
        }
        if ($ligne) {
            $ligne->update(['transaction_id' => $tx->id]);
        }
        Promo::noter($l?->id, $jeton, (int) $q['remise'], $email, $test);
        Payments::webhook($tx);
        Subscriptions::settle($tx, 'completed');

        return $tx->fresh();
    }
}
