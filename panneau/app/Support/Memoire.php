<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Mémoire « affichée tout de suite, rafraîchie après » : une page montre la dernière valeur gardée sans attendre, et si
 * elle a plus de $age secondes, elle est recalculée APRÈS l'envoi de la page (app()->terminating : la réponse est déjà
 * partie, fastcgi_finish_request). Seule la toute première fois attend le calcul. Les valeurs sont gardées 1 jour.
 */
class Memoire
{
    public static function lire(string $cle, int $age, \Closure $calcul): mixed
    {
        $e = Cache::get($cle);
        if (is_array($e) && array_key_exists('v', $e)) {
            if (time() - (int) $e['le'] > $age && Cache::add($cle.':maj', 1, 120)) {
                app()->terminating(function () use ($cle, $calcul) {
                    try {
                        self::calculer($cle, $calcul);
                    } catch (\Throwable $x) {
                        Log::warning('Mémoire : rafraîchissement raté', ['cle' => $cle, 'erreur' => $x->getMessage()]);
                    } finally {
                        Cache::forget($cle.':maj');
                    }
                });
            }

            return $e['v'];
        }

        return self::calculer($cle, $calcul);
    }

    /** Calcule maintenant et garde le résultat (rien n'est gardé si le calcul renvoie null : il sera refait). */
    public static function calculer(string $cle, \Closure $calcul): mixed
    {
        $v = $calcul();
        if ($v !== null) {
            Cache::put($cle, ['le' => time(), 'v' => $v], 86400);
        }

        return $v;
    }

    public static function oublier(string $cle): void
    {
        Cache::forget($cle);
    }

    /** Âge de la valeur gardée, en secondes (null s'il n'y en a pas). */
    public static function age(string $cle): ?int
    {
        $e = Cache::get($cle);

        return is_array($e) && isset($e['le']) ? time() - (int) $e['le'] : null;
    }
}
