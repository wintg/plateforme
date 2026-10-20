<?php

namespace App\Support;

/**
 * Jeton de passation entre Tchin et les plateformes du groupe.
 *
 * Un corps JSON encodé en base64url, suivi d'une signature HMAC calculée avec
 * la clé partagée. Court par nature : il ne sert qu'à traverser une redirection
 * ou une réponse d'API, pas à rester en mémoire.
 */
class PartnerToken
{
    /** Fabrique un jeton valable quelques minutes. */
    public static function make(array $donnees, int $secondes = 180): string
    {
        // n : rend chaque jeton unique, pour qu'il ne serve qu'une fois (Api\PartenaireController::acces).
        $charge = $donnees + ['exp' => time() + $secondes, 'n' => bin2hex(random_bytes(8))];

        $corps = rtrim(strtr(base64_encode(json_encode($charge)), '+/', '-_'), '=');

        return $corps.'.'.hash_hmac('sha256', $corps, (string) config('tchin.partner_key'));
    }

    /** Relit un jeton. Renvoie null s'il est faux, abîmé ou périmé. */
    public static function read(?string $jeton): ?array
    {
        if (! $jeton) {
            return null;
        }

        [$corps, $signature] = array_pad(explode('.', $jeton, 2), 2, '');

        if ($corps === '' || $signature === '') {
            return null;
        }

        // Comparaison à temps constant : une comparaison ordinaire laisserait
        // deviner la signature octet par octet.
        $attendue = hash_hmac('sha256', $corps, (string) config('tchin.partner_key'));

        if (! hash_equals($attendue, $signature)) {
            return null;
        }

        $charge = json_decode(base64_decode(strtr($corps, '-_', '+/')) ?: '', true);

        if (! is_array($charge) || (int) ($charge['exp'] ?? 0) < time()) {
            return null;
        }

        return $charge;
    }
}
