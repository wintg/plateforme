<?php

namespace App\Services;

use App\Models\PaymentMethod;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Le catalogue des moyens de paiement, lu depuis la base.
 *
 * `mobileMoney()` rend exactement la forme que `config('operators.methods')`
 * avait dans le fichier : c'est ce qui permet aux vingt-six endroits qui la
 * lisent de continuer sans rien changer.
 *
 * Si la table est vide ou la base injoignable, on rend le fichier. Une panne de
 * base ne doit pas éteindre les paiements.
 */
class Catalogue
{
    public const CLE_CACHE = 'catalogue:mobile_money';
    public const CLE_DROITS = 'catalogue:droits';

    /** Le Mobile Money, dans la forme attendue par la configuration. */
    public static function mobileMoney(): array
    {
        return Cache::rememberForever(self::CLE_CACHE, function () {
            $depuisLaBase = self::lire();

            return $depuisLaBase ?: (array) config('operators.methods', []);
        });
    }

    /** Les moyens d'un type donné, groupés par pays. Pour l'affichage public. */
    public static function parType(string $type, bool $seulementActifs = true): array
    {
        if (! self::table()) {
            return [];
        }

        $q = PaymentMethod::where('type', $type)->orderBy('position')->orderBy('id');
        if ($seulementActifs) {
            $q->where('active', true);
        }

        return $q->get()->groupBy('country')->map->values()->all();
    }

    /** Un type est-il ouvert au public ? Carte, crypto et virement attendent leur heure. */
    public static function typeActif(string $type): bool
    {
        if ($type === 'mobile_money') {
            return true;
        }

        return (bool) \App\Models\Setting::get('type_actif:'.$type, '');
    }

    /**
     * Les droits accordés par l'administration, moyen par moyen.
     *
     * `[code => ['payin' => bool, 'payout' => bool]]`. Un moyen absent de la
     * table n'est pas bridé : sans ligne, rien à interdire.
     */
    public static function droits(): array
    {
        return Cache::rememberForever(self::CLE_DROITS, function () {
            if (! self::table()) {
                return [];
            }

            try {
                return PaymentMethod::get(['code', 'payin', 'payout'])
                    ->keyBy('code')
                    ->map(fn ($m) => ['payin' => (bool) $m->payin, 'payout' => (bool) $m->payout])
                    ->all();
            } catch (\Throwable $e) {
                return [];
            }
        });
    }

    /** L'administration autorise-t-elle ce sens pour ce moyen ? */
    public static function autorise(string $code, string $sens): bool
    {
        $droits = self::droits();

        // Pas de ligne : on n'interdit rien. C'est le fichier qui mène, comme avant.
        return ! isset($droits[$code]) || (bool) ($droits[$code][$sens] ?? true);
    }

    public static function videCache(): void
    {
        Cache::forget(self::CLE_CACHE);
        Cache::forget(self::CLE_DROITS);
    }

    /** La table existe-t-elle ? Avant la migration, non. */
    protected static function table(): bool
    {
        try {
            return Schema::hasTable('payment_methods');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Les lignes Mobile Money, remises dans la forme du fichier : mêmes clés,
     * même ordre, `meta` réétalé à plat (payout_mode, ussd, otp_hint).
     */
    protected static function lire(): array
    {
        if (! self::table()) {
            return [];
        }

        try {
            // Seulement les moyens affichés : un moyen retiré de l'offre ne doit
            // pas rester sur la page de paiement, grisé « indisponible ». Il
            // reste dans l'administration, prêt à revenir d'un clic.
            $lignes = PaymentMethod::where('type', 'mobile_money')
                ->where('active', true)
                ->orderBy('country')->orderBy('position')->orderBy('id')
                ->get();
        } catch (\Throwable $e) {
            return [];
        }

        if ($lignes->isEmpty()) {
            return [];
        }

        return $lignes->groupBy('country')->map(fn ($liste) => $liste->map(function ($m) {
            $ligne = [
                'code'   => $m->code,
                'name'   => $m->name,
                'img'    => $m->img,
                'flow'   => $m->flow ?: 'push',
                'active' => (bool) $m->active,
            ];

            foreach ((array) $m->meta as $cle => $valeur) {
                if (filled($valeur)) {
                    $ligne[$cle] = $valeur;
                }
            }

            return $ligne;
        })->values()->all())->all();
    }
}
