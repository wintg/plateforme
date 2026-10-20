<?php

namespace App\Services;

use App\Models\PaymentLink;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * La réduction du moyen « du jour » (19 oct. 2026, demandé) : sur chaque page de paiement (liens,
 * formulaires, feuille de l'API) et sur la recharge du compte, Tchin tire au hasard UN des moyens
 * proposés (Mobile Money, crypto, et compte Tchin pour l'API) et y pose un badge « -0,25 % ».
 * Le client qui paie par ce moyen paie 0,25 % de moins ; c'est pris sur les frais de Tchin :
 * le marchand reçoit exactement la même chose.
 *
 * Le tirage est le même toute la journée pour un même lien (ou un même compte) : la page et le
 * serveur le retrouvent sans rien garder. Les garde-fous de l'administration restent (réglage
 * « remises » activé, budget du mois, Tchin en gain : Relances::remisePossible) ; en mode test,
 * le badge s'affiche toujours et rien n'entre dans le budget.
 * Les relances par e-mail n'offrent plus de remise : elles rappellent seulement de réessayer.
 */
class Promo
{
    /** Le taux : 0,25 % (réglage relances_taux, en %). */
    public static function taux(): float
    {
        return round(min(0.005, max(0.0025, ((float) Setting::get('relances_taux', 0.25)) / 100)), 5);
    }

    /** Le moyen tiré au hasard pour cette clé aujourd'hui (null : pas de réduction en ce moment). */
    public static function moyen(string $cle, array $moyens, bool $test = false): ?string
    {
        $moyens = array_values(array_unique(array_filter($moyens)));
        if (! $moyens || (! $test && ! Relances::remisePossible())) {
            return null;
        }
        sort($moyens);

        return $moyens[crc32($cle.'|'.now()->fuseau()->format('Y-m-d').'|'.implode(',', $moyens)) % count($moyens)];
    }

    /** Les moyens que la page de ce lien propose (le même calcul que la page). */
    public static function moyensDuLien(PaymentLink $l): array
    {
        $m = [];
        if (in_array((string) $l->payment_methods, ['', 'momo', 'both'], true)) {
            $m[] = 'momo';
        }
        if (PaiementsCrypto::accepte($l) && PaiementsCrypto::ouvertes()) {
            $m[] = 'crypto';
        }
        if (PaiementsTchin::accepte($l)) {
            $m[] = 'tchin';
        }

        return $m ?: ['momo'];
    }

    public static function moyenDuLien(PaymentLink $l): ?string
    {
        return self::moyen('lien:'.$l->token, self::moyensDuLien($l), $l->isSandbox());
    }

    /**
     * La réduction en F CFA pour ce paiement, ou 0 : seulement par le moyen tiré, et si les frais
     * de Tchin la couvrent (au moins deux fois) et que le budget du mois le permet.
     */
    public static function pour(?string $moyenTire, string $moyenPaye, int $montant, int $frais, bool $test = false): int
    {
        if (! $moyenTire || $moyenTire !== $moyenPaye || $montant <= 0) {
            return 0;
        }
        $r = (int) floor($montant * self::taux());
        if ($r <= 0 || $frais < 2 * $r) {
            return 0;
        }
        if (! $test && Relances::depenseMois() + $r > Relances::budgetMois()) {
            return 0;
        }

        return $r;
    }

    /**
     * Le compte Tchin (19 oct. 2026, demandé) : pas de frais, donc la réduction est offerte par Tchin
     * (le client paie 0,25 % de moins, le marchand reçoit le prix entier) ; seulement le budget du mois.
     */
    public static function pourTchin(?string $moyenTire, int $montant, bool $test = false): int
    {
        if ($moyenTire !== 'tchin' || $montant <= 0) {
            return 0;
        }
        $r = (int) floor($montant * self::taux());
        if ($r <= 0 || (! $test && Relances::depenseMois() + $r > Relances::budgetMois())) {
            return 0;
        }

        return $r;
    }

    /** La réduction donnée sur ce paiement : elle compte dans le budget quand le paiement réussit (Relances::constaterUsages). */
    public static function noter(?int $lienId, string $jetonPaiement, int $remise, ?string $email = null, bool $test = false): void
    {
        if ($remise <= 0 || $test) {
            return;
        }
        DB::table('remises_paiement')->insert([
            'code' => (string) Str::uuid(), 'payment_link_id' => (int) $lienId, 'email' => mb_strtolower((string) $email),
            'taux' => self::taux(), 'raison' => 'promo', 'provider_token' => $jetonPaiement, 'montant' => $remise,
            'expire_le' => now()->addDay(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** La recharge du compte (tableau de bord) : « argent » ou « crypto », tiré pour ce compte aujourd'hui. */
    public static function moyenCompte(\App\Models\User $u): ?string
    {
        $crypto = (bool) Setting::get('type_actif:crypto');

        return self::moyen('compte:'.$u->id, $crypto ? ['argent', 'crypto'] : ['argent']);
    }

    /** Pour la page : ['moyen' => …, 'taux' => 0.0025] ou null. */
    public static function pourPage(PaymentLink $l): ?array
    {
        $m = self::moyenDuLien($l);

        return $m ? ['moyen' => $m, 'taux' => self::taux()] : null;
    }
}
