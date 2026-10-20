<?php

namespace App\Services;

use App\Models\Transaction;

/**
 * Grille de frais Tchin (commission facturée au marchand), basée sur le pays
 * (groupe d'opérateurs) et le VOLUME MENSUEL du marchand (paliers dégressifs).
 * Les taux sont définis dans config('tchin.fees').
 */
class FeeSchedule
{
    public static function payinGroup(string $country): string
    {
        return strtoupper($country) === 'BJ' ? 'A' : 'B';
    }

    public static function payoutGroup(string $country): string
    {
        $c = strtoupper($country);
        if ($c === 'BJ') {
            return 'A';
        }

        return in_array($c, ['SN', 'CM'], true) ? 'B2' : 'B1';
    }

    /** Le taux de la grille pour ce pays : le plus haut des réseaux Mobile Money actifs (null : pas de grille). */
    public static function grille(string $country, string $colonne): ?float
    {
        $v = \App\Models\PaymentMethod::where('country', strtoupper($country))->where('active', true)
            ->whereNotIn('type', ['crypto', 'card'])->whereNotIn('code', ['visa', 'mastercard'])->max($colonne);

        return $v !== null ? round((float) $v / 100, 5) : null;
    }

    /** Sélectionne le taux selon le volume (paliers [plafond_exclusif|null, taux]). */
    protected static function pick(array $tiers, int $volume): float
    {
        foreach ($tiers as $tier) {
            [$max, $rate] = $tier;
            if ($max === null || $volume < $max) {
                return (float) $rate;
            }
        }

        return (float) ($tiers[count($tiers) - 1][1] ?? 0.05);
    }

    public static function payinRate(string $country, int $monthlyVolume): float
    {
        // La grille de l'administration (moyens de paiement) fait foi (19 oct. 2026) : 4 % dans les 3 pays.
        if (($grille = self::grille($country, 'payin_fee')) !== null) {
            return $grille;
        }
        $g = self::payinGroup($country);
        $tiers = config("tchin.fees.payin.$g", config('tchin.fees.payin.B', [[null, 0.04]]));

        return self::pick($tiers, $monthlyVolume);
    }

    public static function payoutRate(string $country, int $monthlyVolume): float
    {
        if (($grille = self::grille($country, 'payout_fee')) !== null) {
            return $grille;
        }
        $g = self::payoutGroup($country);
        $tiers = config("tchin.fees.payout.$g", config('tchin.fees.payout.B1', [[null, 0.034]]));

        return self::pick($tiers, $monthlyVolume);
    }

    /** Volume d'encaissement (payin) confirmé du marchand sur le mois en cours. */
    public static function monthlyPayinVolume(int $userId): int
    {
        return (int) Transaction::where('user_id', $userId)
            ->where('status', 'completed')
            ->where('env', 'live')   // un essai ne fait pas baisser les frais réels
            ->where(function ($q) { $q->whereNull('type')->orWhere('type', 'payin'); })
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('amount');
    }

    /** Volume de retrait (payout) du marchand sur le mois en cours. */
    public static function monthlyPayoutVolume(int $userId): int
    {
        return (int) Transaction::where('user_id', $userId)
            ->where('type', 'payout')
            ->where('env', 'live')
            ->whereIn('status', ['completed', 'pending'])
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('amount');
    }

    /**
     * Devis d'encaissement.
     * - feesOnCustomer = false : le marchand absorbe (client paie le montant, marchand reçoit montant − frais).
     * - feesOnCustomer = true  : le client paie le montant majoré pour que le marchand reçoive le montant entier.
     *
     * @return array{charged:int, fee:int, net:int, rate:float}
     */
    public static function quotePayin(int $merchantAmount, string $country, int $userId, bool $feesOnCustomer, bool $allowFreePromo = true): array
    {
        // Marchand parrainé : ses N premiers ENCAISSEMENTS sont offerts (0 % de frais Tchin).
        // ⚠️ La recharge de son propre solde (dépôt) n'entre PAS dans la promo : elle ne
        // compte pas dans le quota, donc l'inclure permettrait des recharges gratuites sans fin.
        $merchant = $allowFreePromo ? \App\Models\User::find($userId) : null;
        if ($merchant && Referral::payinIsFree($merchant)) {
            return ['charged' => $merchantAmount, 'fee' => 0, 'net' => $merchantAmount, 'rate' => 0.0];
        }

        $rate = self::payinRate($country, self::monthlyPayinVolume($userId));

        if ($feesOnCustomer) {
            $charged = (int) ceil($merchantAmount / max(0.0001, 1 - $rate));
            $fee = $charged - $merchantAmount;
            $net = $merchantAmount;
        } else {
            $charged = $merchantAmount;
            $fee = (int) round($merchantAmount * $rate);
            $net = $merchantAmount - $fee;
        }

        return ['charged' => $charged, 'fee' => $fee, 'net' => $net, 'rate' => $rate];
    }

    /**
     * Devis de retrait.
     *
     * @return array{fee:int, net:int, rate:float}
     */
    public static function quotePayout(int $amount, string $country, int $userId, bool $allowFreePromo = false): array
    {
        // Décaissements API offerts : réservé au marchand parrainé, sur ses N premiers.
        // Jamais accordé au retrait depuis le tableau de bord (d'où le défaut à false).
        if ($allowFreePromo && Referral::apiPayoutIsFree(\App\Models\User::find($userId))) {
            return ['fee' => 0, 'net' => $amount, 'rate' => 0.0];
        }

        // Frais personnalisés du marchand (administration, fiche du marchand) : ils
        // remplacent la grille pour tous ses retraits Mobile Money.
        $rate = \App\Models\FraisMarchand::taux($userId, 'retrait_mobile_money')
            ?? self::payoutRate($country, self::monthlyPayoutVolume($userId));
        $fee = (int) round($amount * $rate);

        return ['fee' => $fee, 'net' => $amount - $fee, 'rate' => $rate];
    }
}
