<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Ce que la plateforme a réellement fait, pour l'annoncer en page d'accueil.
 *
 * Tout vient de la base. Rien n'est saisi à la main : un chiffre qu'on écrit
 * soi-même vieillit le jour où on l'écrit.
 */
class Chiffres
{
    public const CLE = 'chiffres:accueil';

    /** Dix minutes : assez frais pour être vrai, assez long pour ne rien coûter. */
    public const DUREE = 600;

    /** La fenêtre de ce qu'on appelle « ce mois-ci ». */
    public const JOURS = 30;

    public static function accueil(): array
    {
        return Cache::remember(self::CLE, self::DUREE, fn () => self::calculer());
    }

    public static function videCache(): void
    {
        Cache::forget(self::CLE);
    }

    protected static function calculer(): array
    {
        try {
            $depuis = now()->subDays(self::JOURS);

            // Les comptes ouverts. Un compte bloqué n'est plus un marchand.
            $marchands = User::where('blocked', false)->count();

            // Les opérations RÉUSSIES, des deux produits : celles des marchands
            // et les envois du grand public. Les deux passent par la plateforme,
            // les deux comptent. Le test ne compte pas.
            $marchand = fn () => Transaction::where('status', 'completed')
                ->where(fn ($q) => $q->where('env', 'live')->orWhereNull('env'))
                ->where('created_at', '>=', $depuis);

            $envoi = fn () => DB::table('envois')
                ->where('status', 'termine')
                ->where('created_at', '>=', $depuis);

            $operations = $marchand()->count() + $envoi()->count();
            $volume = (int) round((float) $marchand()->sum('amount') + (float) $envoi()->sum('amount'));

            return [
                'marchands'  => self::annonce($marchands),
                'operations' => self::annonce($operations),
                'volume'     => self::annonce($volume),
                'jours'      => self::JOURS,
            ];
        } catch (\Throwable $e) {
            // Une panne de base ne doit pas emporter la page d'accueil.
            return [
                'marchands'  => null,
                'operations' => null,
                'volume'     => null,
                'jours'      => self::JOURS,
            ];
        }
    }

    /**
     * Le nombre tel qu'on l'annonce.
     *
     * Rend `['exact', 'affiche', 'plus']`. `affiche` est arrondi VERS LE BAS —
     * « plus de 60 » reste vrai tant qu'il y en a 69, et ne change pas à chaque
     * inscription. `plus` dit si le mot « plus de » a lieu d'être : quand
     * l'arrondi ne retire rien, ou qu'il tomberait à zéro, on donne le compte
     * exact et on se tait.
     */
    protected static function annonce(int $n): array
    {
        $pas = match (true) {
            $n < 100     => 10,
            $n < 1_000   => 50,
            $n < 10_000  => 100,
            $n < 100_000 => 1_000,
            default      => 10_000,
        };

        $arrondi = intdiv($n, $pas) * $pas;

        if ($arrondi < $pas) {
            return ['exact' => $n, 'affiche' => $n, 'plus' => false];
        }

        return ['exact' => $n, 'affiche' => $arrondi, 'plus' => $arrondi < $n];
    }
}
