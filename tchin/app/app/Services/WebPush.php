<?php

namespace App\Services;

use App\Models\AbonnementPush;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Les notifications push du navigateur (Web Push), sans bibliothèque : le
 * protocole tient en trois pièces, toutes faites avec OpenSSL.
 *   - VAPID (RFC 8292) : le site signe (ES256) un jeton que le service push du
 *     navigateur (Google, Mozilla, Apple, Microsoft) vérifie avec notre clé
 *     publique — la même que le navigateur a reçue pour s'abonner ;
 *   - le chiffrement (RFC 8291, « aes128gcm ») : une clé P-256 jetable, un
 *     secret partagé (ECDH) avec la clé du navigateur, HKDF, AES-128-GCM. Seul
 *     ce navigateur peut lire le message ; le service push ne voit rien ;
 *   - l'envoi (RFC 8030) : un POST vers l'adresse donnée par le navigateur.
 */
class WebPush
{
    /** L'en-tête DER d'une clé publique P-256 : il ne reste qu'à y coller le point. */
    private const ENTETE_CLE_P256 = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    /** Les seuls services push acceptés : le serveur ne poste nulle part ailleurs. */
    public const SERVICES = ['fcm.googleapis.com', 'push.services.mozilla.com', 'push.apple.com', 'notify.windows.com'];

    public static function serviceAccepte(string $endpoint): bool
    {
        $hote = strtolower((string) parse_url($endpoint, PHP_URL_HOST));
        if (parse_url($endpoint, PHP_URL_SCHEME) !== 'https' || $hote === '') {
            return false;
        }
        foreach (self::SERVICES as $service) {
            if ($hote === $service || str_ends_with($hote, '.'.$service)) {
                return true;
            }
        }

        return false;
    }

    /** La clé publique VAPID (base64url), que le navigateur reçoit pour s'abonner. */
    public static function clePublique(): string
    {
        return self::cles()['public'];
    }

    /**
     * Les clés VAPID du site : créées une seule fois (au déploiement), la privée
     * chiffrée en base. Les changer désabonnerait tous les navigateurs.
     */
    public static function cles(): array
    {
        $public = Setting::get('webpush_public');
        $prive = Setting::getSecret('webpush_prive');
        if ($public && $prive) {
            return ['public' => $public, 'prive' => $prive];
        }

        $cle = self::nouvelleCle();
        openssl_pkey_export($cle, $pem);
        $public = self::b64(self::point($cle));
        Setting::putSecret('webpush_prive', $pem);
        Setting::put('webpush_public', $public);

        return ['public' => $public, 'prive' => $pem];
    }

    /**
     * Envoie un message (tableau JSON) à un navigateur abonné. Rend le code HTTP
     * du service push : 201 reçu, 404/410 abonnement disparu, 0 réseau en panne.
     */
    public static function envoyer(AbonnementPush $abonnement, array $message, string $urgence = 'normal'): int
    {
        if (! self::serviceAccepte($abonnement->endpoint)) {
            return 0;
        }

        try {
            $cles = self::cles();
            $corps = self::chiffrer(json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $abonnement->p256dh, $abonnement->auth);
            $origine = parse_url($abonnement->endpoint, PHP_URL_SCHEME).'://'.parse_url($abonnement->endpoint, PHP_URL_HOST);

            $reponse = Http::withHeaders([
                'Authorization'    => 'vapid t='.self::jeton($origine, $cles['prive']).', k='.$cles['public'],
                'Content-Encoding' => 'aes128gcm',
                'TTL'              => '86400',
                'Urgency'          => $urgence,
            ])->withBody($corps, 'application/octet-stream')->timeout(15)->post($abonnement->endpoint);

            return $reponse->status();
        } catch (\Throwable $e) {
            Log::warning('Push #'.$abonnement->id.' : '.$e->getMessage());

            return 0;
        }
    }

    /**
     * Le message chiffré pour ce navigateur (RFC 8291) : en-tête, puis le contenu.
     * $jetable et $sel ne servent qu'à rejouer l'exemple de la RFC (essai).
     */
    public static function chiffrer(string $contenu, string $p256dh, string $auth, $jetable = null, ?string $sel = null): string
    {
        $clientPublic = self::brut($p256dh);        // 65 octets : le point P-256 du navigateur
        $secretAuth = self::brut($auth);            // 16 octets
        if (strlen($clientPublic) !== 65 || strlen($secretAuth) !== 16) {
            throw new \InvalidArgumentException('clés d’abonnement invalides');
        }

        $jetable ??= self::nouvelleCle();
        $serveurPublic = self::point($jetable);
        $partage = openssl_pkey_derive(self::clePubliqueDe($clientPublic), $jetable, 0);
        if ($partage === false) {
            throw new \RuntimeException('échange de clés impossible');
        }

        $ikm = hash_hkdf('sha256', $partage, 32, "WebPush: info\0".$clientPublic.$serveurPublic, $secretAuth);
        $sel ??= random_bytes(16);
        $cle = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $sel);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $sel);

        // Un seul bloc : le contenu, puis le délimiteur de dernier bloc (0x02).
        $chiffre = openssl_encrypt($contenu."\x02", 'aes-128-gcm', $cle, OPENSSL_RAW_DATA, $nonce, $etiquette);

        return $sel.pack('N', 4096).chr(65).$serveurPublic.$chiffre.$etiquette;
    }

    /** Le jeton VAPID : JWT signé ES256, valable 12 heures, pour ce service push. */
    private static function jeton(string $audience, string $clePrivee): string
    {
        $entete = self::b64(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $contenu = self::b64(json_encode([
            'aud' => $audience,
            'exp' => time() + 12 * 3600,
            'sub' => rtrim((string) config('tchin.url', 'https://tchin.tech'), '/'),
        ], JSON_UNESCAPED_SLASHES));

        openssl_sign($entete.'.'.$contenu, $der, $clePrivee, OPENSSL_ALGO_SHA256);

        return $entete.'.'.$contenu.'.'.self::b64(self::signatureBrute($der));
    }

    /** OpenSSL signe en DER (SEQUENCE de deux entiers) ; le JWT veut r et s bout à bout, 32 octets chacun. */
    private static function signatureBrute(string $der): string
    {
        $pos = 2 + ((ord($der[1]) & 0x80) ? (ord($der[1]) & 0x7f) : 0);
        $brut = '';
        for ($i = 0; $i < 2; $i++) {
            $pos++;                                  // l'étiquette INTEGER (0x02)
            $long = ord($der[$pos++]);
            $brut .= str_pad(ltrim(substr($der, $pos, $long), "\0"), 32, "\0", STR_PAD_LEFT);
            $pos += $long;
        }

        return $brut;
    }

    private static function nouvelleCle()
    {
        return openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    }

    /** Le point public non compressé (0x04 ‖ x ‖ y, 65 octets) d'une clé P-256. */
    private static function point($cle): string
    {
        $ec = openssl_pkey_get_details($cle)['ec'];

        return "\x04".str_pad($ec['x'], 32, "\0", STR_PAD_LEFT).str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
    }

    private static function clePubliqueDe(string $point)
    {
        $der = hex2bin(self::ENTETE_CLE_P256).$point;

        return openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n");
    }

    public static function b64(string $octets): string
    {
        return rtrim(strtr(base64_encode($octets), '+/', '-_'), '=');
    }

    private static function brut(string $b64): string
    {
        return (string) base64_decode(strtr($b64, '-_', '+/').str_repeat('=', (4 - strlen($b64) % 4) % 4), true);
    }
}
