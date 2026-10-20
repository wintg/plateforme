<?php

namespace App\Services;

use App\Models\CountryBalance;
use App\Models\SavingsAccount;
use App\Models\SavingsEntry;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * L'épargne Tchin.
 *
 * Règle du calcul, une bonne fois : chaque soir, on regarde le solde épargné
 * et on ajoute « solde × taux ÷ 365 » à un compteur d'intérêts courus. Le
 * premier de chaque mois, la partie entière de ce compteur devient de l'argent
 * réellement versé sur l'épargne ; le reste (les centimes) continue de courir.
 *
 * Conséquence pratique : l'argent rapporte le jour même où il est déposé, et
 * cesse de rapporter le jour où il est retiré. Aucune date d'anniversaire,
 * aucun blocage — c'est le coffre qui bloque, pas l'épargne.
 */
class Savings
{
    /** Base de calcul : 365 jours, y compris les années bissextiles. */
    public const BASE = 365;

    public const MIN = 500;

    /** Le taux annuel, en proportion (3 % = 0.03), réglé dans l'administration (« Néobanque »). */
    public static function rate(): float
    {
        return \App\Support\Neobanque::tauxEpargne() / 100;
    }

    public static function dailyRate(): float
    {
        return self::rate() / self::BASE;
    }

    /** Le compte d'épargne du pays, créé au besoin. */
    public static function account(int $userId, string $country): SavingsAccount
    {
        return SavingsAccount::firstOrCreate(
            ['user_id' => $userId, 'country' => $country],
            [
                'balance'        => 0,
                'accrued'        => 0,
                'interest_total' => 0,
                // Veille du jour : ce qui est déposé aujourd'hui rapporte dès ce soir.
                'last_accrued_on' => now()->subDay()->toDateString(),
            ],
        );
    }

    /**
     * Intérêts courus à l'instant : ce qui est enregistré, plus la journée en
     * cours, que le traitement de nuit n'a pas encore comptée.
     */
    public static function running(SavingsAccount $a): float
    {
        $derniere = $a->last_accrued_on ? Carbon::parse($a->last_accrued_on)->startOfDay() : now()->subDay()->startOfDay();
        $jours    = (int) max(0, $derniere->diffInDays(now()->startOfDay(), false));

        return (float) $a->accrued + $a->balance * self::dailyRate() * $jours;
    }

    /** Solde estimé au 31 décembre, à solde constant. */
    public static function projection(SavingsAccount $a): int
    {
        $restants = (int) max(0, now()->startOfDay()->diffInDays(now()->endOfYear()->startOfDay(), false));

        return (int) floor($a->balance + self::running($a) + $a->balance * self::dailyRate() * $restants);
    }

    /** Ce que rapporterait une somme placée pendant un an. */
    public static function yearly(int $montant): int
    {
        return (int) round($montant * self::rate());
    }

    /* ------------------------------------------------------------------ */

    /**
     * Dépôt : l'argent quitte le solde disponible du pays et rejoint l'épargne.
     * Renvoie [succès, message d'erreur].
     */
    public static function deposit(User $u, string $country, int $amount): array
    {
        if ($amount < self::MIN) {
            return [false, 'Le dépôt minimum est de '.number_format(self::MIN, 0, ',', ' ').' FCFA.'];
        }

        // Réservation atomique : personne ne dépense deux fois le même franc.
        $reserve = CountryBalance::where('user_id', $u->id)
            ->where('country', $country)
            ->where('balance', '>=', $amount)
            ->decrement('balance', $amount);

        if (! $reserve) {
            return [false, 'Solde insuffisant sur ce pays.'];
        }

        DB::transaction(function () use ($u, $country, $amount) {
            $u->decrement('balance', $amount);

            $compte = self::account($u->id, $country);
            $compte->increment('balance', $amount);
            $compte->refresh();

            self::entry($compte, 'deposit', $amount);
            self::trace($u, $country, 'savings_in', $amount, 'Dépôt sur l’épargne');
        });

        return [true, null];
    }

    /** Retrait : l'épargne revient sur le solde disponible du même pays. */
    public static function withdraw(User $u, string $country, int $amount): array
    {
        if ($amount < 1) {
            return [false, 'Montant invalide.'];
        }

        $reserve = SavingsAccount::where('user_id', $u->id)
            ->where('country', $country)
            ->where('balance', '>=', $amount)
            ->decrement('balance', $amount);

        if (! $reserve) {
            return [false, 'Épargne insuffisante sur ce pays.'];
        }

        DB::transaction(function () use ($u, $country, $amount) {
            CountryBalance::firstOrCreate(['user_id' => $u->id, 'country' => $country], ['balance' => 0])
                ->increment('balance', $amount);
            $u->increment('balance', $amount);

            $compte = self::account($u->id, $country);
            $compte->refresh();

            self::entry($compte, 'withdraw', $amount);
            self::trace($u, $country, 'savings_out', $amount, 'Retrait de l’épargne');
        });

        return [true, null];
    }

    /* ------------------------------------------------------------------ */

    /** Une ligne au relevé de l'épargne. */
    public static function entry(SavingsAccount $a, string $type, int $amount, ?string $note = null): SavingsEntry
    {
        return SavingsEntry::create([
            'savings_account_id' => $a->id,
            'user_id'            => $a->user_id,
            'country'            => $a->country,
            'type'               => $type,
            'amount'             => $amount,
            'balance_after'      => $a->balance,
            'note'               => $note,
        ]);
    }

    /**
     * Une ligne au relevé général : le solde disponible bouge, il doit se voir
     * dans les transactions comme n'importe quel mouvement.
     */
    protected static function trace(User $u, string $country, string $type, int $amount, string $libelle): void
    {
        Transaction::create([
            'user_id'        => $u->id,
            'type'           => $type,
            'country'        => $country,
            'method'         => 'savings',
            'method_name'    => $libelle,
            'amount'         => $amount,
            'fee'            => 0,
            'net'            => $amount,
            'status'         => 'completed',
            'env'            => 'live',
            'provider_token' => 'sav_'.Str::lower(Str::random(16)),
            'credited'       => true,
        ]);
    }
}
