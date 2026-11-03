<?php

namespace App\Support;

use RuntimeException;

/**
 * Le chiffrement des échanges avec WhatsApp Flows (27 oct. 2026).
 *
 * Meta chiffre chaque requête : une clé AES-128 (chiffrée en RSA-OAEP SHA-256 avec notre clé
 * publique, déposée sur le numéro +228 73 38 49 90) protège le contenu en AES-GCM. La réponse
 * repart chiffrée avec la même clé AES et le vecteur inversé (chaque octet XOR 0xFF).
 * PHP n'offre que l'OAEP en SHA-1 : le décodage OAEP SHA-256 est fait ici (RFC 8017, 7.1.2).
 *
 * Le jeton du Flow (flow_token) est fabriqué par l'espace Wintg (Letou) quand il envoie le Flow :
 * il porte le numéro WhatsApp du client et une date d'expiration, signés avec FLUX_WHATSAPP_CLE
 * (la même clé dans les deux .env).
 */
class FluxWhatsApp
{
    public const CLE_PRIVEE = 'app/private/flux_whatsapp_prive.pem';

    /** @return array{0: array, 1: string, 2: string} [requête déchiffrée, clé AES, vecteur] */
    public static function dechiffrer(array $corps): array
    {
        $cleChiffree = base64_decode((string) ($corps['encrypted_aes_key'] ?? ''), true);
        $donnees = base64_decode((string) ($corps['encrypted_flow_data'] ?? ''), true);
        $iv = base64_decode((string) ($corps['initial_vector'] ?? ''), true);
        if (! $cleChiffree || ! $donnees || ! $iv || strlen($donnees) < 17) {
            throw new RuntimeException('Requête Flow incomplète');
        }

        $prive = openssl_pkey_get_private((string) file_get_contents(storage_path(self::CLE_PRIVEE)));
        if (! $prive || ! openssl_private_decrypt($cleChiffree, $brut, $prive, OPENSSL_NO_PADDING)) {
            throw new RuntimeException('Clé AES illisible');
        }
        $aes = self::oaepSha256($brut, openssl_pkey_get_details($prive)['bits'] / 8);

        $clair = openssl_decrypt(substr($donnees, 0, -16), 'aes-128-gcm', $aes, OPENSSL_RAW_DATA, $iv, substr($donnees, -16));
        if ($clair === false) {
            throw new RuntimeException('Contenu illisible');
        }

        return [json_decode($clair, true) ?: [], $aes, $iv];
    }

    public static function chiffrer(array $reponse, string $aes, string $iv): string
    {
        $inverse = $iv ^ str_repeat("\xFF", strlen($iv));
        $chiffre = openssl_encrypt(json_encode($reponse, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'aes-128-gcm', $aes, OPENSSL_RAW_DATA, $inverse, $tag);

        return base64_encode($chiffre.$tag);
    }

    /** Décodage EME-OAEP avec SHA-256 et MGF1-SHA-256, étiquette vide. */
    private static function oaepSha256(string $em, int $k): string
    {
        $em = str_pad($em, $k, "\0", STR_PAD_LEFT);
        $h = 32;
        if ($em[0] !== "\0") {
            throw new RuntimeException('OAEP : premier octet');
        }
        $seedMasque = substr($em, 1, $h);
        $dbMasque = substr($em, 1 + $h);
        $seed = $seedMasque ^ self::mgf1($dbMasque, $h);
        $db = $dbMasque ^ self::mgf1($seed, strlen($dbMasque));
        if (! hash_equals(hash('sha256', '', true), substr($db, 0, $h))) {
            throw new RuntimeException('OAEP : étiquette');
        }
        $reste = ltrim(substr($db, $h), "\0");
        if ($reste === '' || $reste[0] !== "\x01") {
            throw new RuntimeException('OAEP : séparateur');
        }

        return substr($reste, 1);
    }

    private static function mgf1(string $graine, int $longueur): string
    {
        $t = '';
        for ($i = 0; strlen($t) < $longueur; $i++) {
            $t .= hash('sha256', $graine.pack('N', $i), true);
        }

        return substr($t, 0, $longueur);
    }

    /** Le numéro WhatsApp porté par le jeton, ou null s'il est faux ou expiré. */
    public static function numeroDuJeton(?string $jeton): ?string
    {
        $cle = (string) config('flux_whatsapp.cle');
        if ($cle === '' || ! $jeton || substr_count($jeton, '.') !== 1) {
            return null;
        }
        [$corps, $signature] = explode('.', $jeton);
        if (! hash_equals(self::b64(hash_hmac('sha256', $corps, $cle, true)), $signature)) {
            return null;
        }
        $d = json_decode((string) base64_decode(strtr($corps, '-_', '+/')), true);
        if (! is_array($d) || ($d['e'] ?? 0) < time() || ! preg_match('/^\d{8,15}$/', (string) ($d['w'] ?? ''))) {
            return null;
        }

        return (string) $d['w'];
    }

    /** La preuve envoyée à l'espace Wintg avec le compte relié (il la revérifie). */
    public static function preuve(string $numero, int $compte): string
    {
        return hash_hmac('sha256', $numero.'|'.$compte, (string) config('flux_whatsapp.cle'));
    }

    private static function b64(string $brut): string
    {
        return rtrim(strtr(base64_encode($brut), '+/', '-_'), '=');
    }
}
