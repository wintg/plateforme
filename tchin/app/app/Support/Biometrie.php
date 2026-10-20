<?php

namespace App\Support;

use App\Models\Biometrie as Cle;
use App\Models\User;

/**
 * La biométrie (28 sept. 2026) : l'empreinte ou le visage du téléphone
 * confirment un envoi à la place du Tchin PIN.
 *
 * C'est WebAuthn, fait main (pas de paquet, comme le Web Push) : l'appareil
 * garde une clé privée qui ne le quitte jamais et ne signe qu'après avoir
 * reconnu son propriétaire (« user verification »). Tchin garde la clé
 * publique (table biometries) et vérifie chaque signature. Rien de
 * biométrique ne quitte le téléphone.
 *
 *  - Enregistrement : optionsCreation() → navigator.credentials.create() →
 *    enregistrer() lit l'objet d'attestation (CBOR), vérifie le défi (usage
 *    unique, 5 min), l'origine, le site (rpIdHash), la présence ET la
 *    vérification de l'utilisateur, puis garde la clé (COSE → PEM).
 *    L'attestation n'est pas vérifiée (« none ») : peu importe le modèle.
 *  - Confirmation : optionsConfirmation($u, $objet) → navigator.credentials.get()
 *    → verifier($u, $reponse, $objet). Le défi est LIÉ à l'opération (son
 *    empreinte est gardée avec lui) : une signature obtenue pour envoyer 1 000 F
 *    à Awa ne peut pas servir à envoyer 50 000 F à un autre.
 */
class Biometrie
{
    public const DUREE_DEFI = 300;

    protected const ES256 = -7;

    protected const RS256 = -257;

    /** Le site (« relying party ») : l'hôte de APP_URL, sans www. */
    public static function rpId(): string
    {
        $h = (string) (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'tchin.tech');

        return (string) preg_replace('/^www\./', '', $h);
    }

    /** Les origines acceptées : le site, avec ou sans www. */
    public static function origines(): array
    {
        return ['https://'.self::rpId(), 'https://www.'.self::rpId()];
    }

    public static function nombre(User $u): int
    {
        return Cle::where('user_id', $u->id)->count();
    }

    /**
     * Les identifiants des appareils enregistrés : la page s'en sert pour
     * savoir si la clé retenue par CET appareil existe encore (retirée
     * ailleurs, elle s'oublie). Ce ne sont pas des secrets : l'appareil les
     * reçoit de toute façon à chaque confirmation.
     */
    public static function identifiants(User $u): array
    {
        return Cle::where('user_id', $u->id)->pluck('credential_id')->values()->all();
    }

    /** Retire la biométrie d'un appareil (Paramètres). */
    public static function retirer(User $u, string $id): bool
    {
        return Cle::where('user_id', $u->id)->where('credential_id', $id)->delete() > 0;
    }

    /* ================= Enregistrer un appareil ================= */

    public static function optionsCreation(User $u): array
    {
        return [
            'challenge' => self::nouveauDefi('creation', 'creation:'.$u->id),
            'rp'        => ['name' => 'Tchin', 'id' => self::rpId()],
            // Un identifiant opaque : jamais l'id ni l'e-mail en clair dans l'appareil.
            'user'      => [
                'id'          => self::b64u(substr(hash_hmac('sha256', 'biometrie:'.$u->id, (string) config('app.key'), true), 0, 16)),
                'name'        => (string) ($u->username ? $u->username.NomUtilisateur::DOMAINE : $u->email),
                'displayName' => (string) ($u->owner_name ?: ($u->business_name ?: ($u->username ?: $u->email))),
            ],
            'pubKeyCredParams'       => [['type' => 'public-key', 'alg' => self::ES256], ['type' => 'public-key', 'alg' => self::RS256]],
            'authenticatorSelection' => ['authenticatorAttachment' => 'platform', 'userVerification' => 'required', 'residentKey' => 'discouraged', 'requireResidentKey' => false],
            'attestation'            => 'none',
            'timeout'                => 60000,
            // Pas deux fois le même appareil.
            'excludeCredentials'     => Cle::where('user_id', $u->id)->pluck('credential_id')
                ->map(fn ($id) => ['type' => 'public-key', 'id' => $id])->values()->all(),
        ];
    }

    /** Garde la clé d'un appareil. Lève \DomainException (message pour le client). */
    public static function enregistrer(User $u, array $r, ?string $appareil = null): Cle
    {
        $defi = self::defiAttendu('creation', 'creation:'.$u->id);
        $clientJson = self::deb64u((string) ($r['clientDataJSON'] ?? ''));
        self::verifierClient(json_decode($clientJson, true), 'webauthn.create', $defi);

        $att = self::cbor(self::deb64u((string) ($r['attestationObject'] ?? '')));
        if (! is_array($att) || ! is_string($att['authData'] ?? null)) {
            throw new \DomainException('Réponse du téléphone illisible. Réessayez.');
        }
        $a = self::lireAuthData($att['authData'], true);
        $id = self::b64u($a['credentialId']);
        if (isset($r['id']) && (string) $r['id'] !== '' && ! hash_equals($id, (string) $r['id'])) {
            throw new \DomainException('Réponse du téléphone incohérente. Réessayez.');
        }
        [$pem, $alg] = self::coseVersPem($a['cle']);
        if (Cle::where('credential_id', $id)->exists()) {
            throw new \DomainException('La biométrie est déjà activée sur ce téléphone.');
        }

        return Cle::create([
            'user_id' => $u->id, 'credential_id' => $id, 'cle_publique' => $pem, 'alg' => $alg,
            'compteur' => $a['compteur'], 'appareil' => $appareil ? mb_substr($appareil, 0, 120) : null,
        ]);
    }

    /* ================= Confirmer une opération ================= */

    /** Les options de navigator.credentials.get() pour cette opération, ou null sans appareil enregistré. */
    public static function optionsConfirmation(User $u, string $objet): ?array
    {
        $ids = Cle::where('user_id', $u->id)->pluck('credential_id');
        if ($ids->isEmpty()) {
            return null;
        }

        return [
            'challenge'        => self::nouveauDefi('confirmation', $u->id.'|'.$objet),
            'rpId'             => self::rpId(),
            'allowCredentials' => $ids->map(fn ($id) => ['type' => 'public-key', 'id' => $id])->values()->all(),
            'userVerification' => 'required',
            'timeout'          => 60000,
        ];
    }

    /** Vérifie la signature de l'appareil pour CETTE opération. Lève \DomainException. */
    public static function verifier(User $u, array $r, string $objet): void
    {
        $defi = self::defiAttendu('confirmation', $u->id.'|'.$objet);
        $cle = Cle::where('user_id', $u->id)->where('credential_id', (string) ($r['id'] ?? ''))->first();
        if (! $cle) {
            throw new \DomainException('La biométrie n’est pas activée sur ce téléphone. Utilisez votre Tchin PIN.');
        }
        $clientJson = self::deb64u((string) ($r['clientDataJSON'] ?? ''));
        self::verifierClient(json_decode($clientJson, true), 'webauthn.get', $defi);
        $authData = self::deb64u((string) ($r['authenticatorData'] ?? ''));
        $a = self::lireAuthData($authData, false);
        $signature = self::deb64u((string) ($r['signature'] ?? ''));
        if (openssl_verify($authData.hash('sha256', $clientJson, true), $signature, $cle->cle_publique, OPENSSL_ALGO_SHA256) !== 1) {
            throw new \DomainException('Biométrie refusée. Utilisez votre Tchin PIN.');
        }
        // Le compteur de l'appareil, s'il en tient un, ne fait que monter : sinon
        // la clé a peut-être été copiée.
        if (($a['compteur'] > 0 || $cle->compteur > 0) && $a['compteur'] <= $cle->compteur) {
            throw new \DomainException('Biométrie refusée. Utilisez votre Tchin PIN.');
        }
        $cle->forceFill(['compteur' => $a['compteur'], 'utilisee_at' => now()])->save();
    }

    /* ================= Le défi ================= */

    /** Un défi neuf, gardé dans la session avec l'empreinte de ce qu'il autorise. */
    protected static function nouveauDefi(string $usage, string $objet): string
    {
        $defi = self::b64u(random_bytes(32));
        session()->put('biometrie.'.$usage, ['c' => $defi, 'o' => hash('sha256', $objet), 't' => time()]);

        return $defi;
    }

    /** Le défi attendu, repris de la session (il ne sert qu'une fois). */
    protected static function defiAttendu(string $usage, string $objet): string
    {
        $d = session()->pull('biometrie.'.$usage);
        if (! is_array($d) || empty($d['c']) || time() - (int) ($d['t'] ?? 0) > self::DUREE_DEFI) {
            throw new \DomainException('La demande a expiré. Recommencez.');
        }
        if (! hash_equals((string) ($d['o'] ?? ''), hash('sha256', $objet))) {
            throw new \DomainException('La confirmation ne correspond pas à cette opération. Recommencez.');
        }

        return (string) $d['c'];
    }

    protected static function verifierClient($client, string $type, string $defi): void
    {
        if (! is_array($client) || ($client['type'] ?? '') !== $type) {
            throw new \DomainException('Réponse du téléphone invalide. Réessayez.');
        }
        if (! hash_equals($defi, (string) ($client['challenge'] ?? ''))) {
            throw new \DomainException('La demande ne correspond pas. Recommencez.');
        }
        if (! in_array((string) ($client['origin'] ?? ''), self::origines(), true)) {
            throw new \DomainException('Origine refusée.');
        }
    }

    /**
     * authenticatorData : rpIdHash (32) · drapeaux (1) · compteur (4) · puis, à
     * l'enregistrement, aaguid (16) · longueur (2) · identifiant · clé COSE.
     */
    protected static function lireAuthData(string $b, bool $avecCle): array
    {
        if (strlen($b) < 37) {
            throw new \DomainException('Réponse du téléphone illisible. Réessayez.');
        }
        if (! hash_equals(hash('sha256', self::rpId(), true), substr($b, 0, 32))) {
            throw new \DomainException('Site refusé.');
        }
        $drapeaux = ord($b[32]);
        if (! ($drapeaux & 0x01) || ! ($drapeaux & 0x04)) {
            throw new \DomainException('Le téléphone n’a pas vérifié votre empreinte ou votre visage.');
        }
        $a = ['drapeaux' => $drapeaux, 'compteur' => unpack('N', substr($b, 33, 4))[1]];
        if ($avecCle) {
            if (! ($drapeaux & 0x40) || strlen($b) < 55) {
                throw new \DomainException('Le téléphone n’a pas donné de clé. Réessayez.');
            }
            $longueur = unpack('n', substr($b, 53, 2))[1];
            if ($longueur < 1 || strlen($b) < 55 + $longueur) {
                throw new \DomainException('Réponse du téléphone illisible. Réessayez.');
            }
            $a['credentialId'] = substr($b, 55, $longueur);
            [$a['cle']] = self::cborItem($b, 55 + $longueur);
            if (! is_array($a['cle'])) {
                throw new \DomainException('Clé du téléphone illisible. Réessayez.');
            }
        }

        return $a;
    }

    /* ================= COSE → PEM ================= */

    /** @return array{0: string, 1: int} la clé en PEM, et son algorithme */
    protected static function coseVersPem(array $k): array
    {
        $kty = $k[1] ?? null;
        $alg = $k[3] ?? null;
        if ($kty === 2 && $alg === self::ES256 && ($k[-1] ?? null) === 1) {
            $x = (string) ($k[-2] ?? '');
            $y = (string) ($k[-3] ?? '');
            if (strlen($x) !== 32 || strlen($y) !== 32) {
                throw new \DomainException('Clé du téléphone invalide.');
            }
            // SubjectPublicKeyInfo d'une clé P-256 : l'en-tête fixe, puis le point non compressé.
            $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200')."\x04".$x.$y;
        } elseif ($kty === 3 && $alg === self::RS256) {
            $rsa = self::derSequence(self::derEntier((string) ($k[-1] ?? '')).self::derEntier((string) ($k[-2] ?? '')));
            $der = self::derSequence(self::derSequence(hex2bin('06092a864886f70d0101010500')).self::derBits($rsa));
        } else {
            throw new \DomainException('Ce téléphone propose un type de clé non pris en charge.');
        }
        $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";
        if (openssl_pkey_get_public($pem) === false) {
            throw new \DomainException('Clé du téléphone invalide.');
        }

        return [$pem, (int) $alg];
    }

    protected static function derLongueur(int $n): string
    {
        if ($n < 0x80) {
            return chr($n);
        }
        $s = '';
        while ($n > 0) {
            $s = chr($n & 0xff).$s;
            $n >>= 8;
        }

        return chr(0x80 | strlen($s)).$s;
    }

    protected static function derSequence(string $c): string
    {
        return "\x30".self::derLongueur(strlen($c)).$c;
    }

    protected static function derEntier(string $v): string
    {
        $v = ltrim($v, "\x00");
        if ($v === '' || (ord($v[0]) & 0x80)) {
            $v = "\x00".$v;
        }

        return "\x02".self::derLongueur(strlen($v)).$v;
    }

    protected static function derBits(string $c): string
    {
        return "\x03".self::derLongueur(strlen($c) + 1)."\x00".$c;
    }

    /* ================= CBOR (le strict nécessaire) ================= */

    protected static function cbor(string $b)
    {
        return self::cborItem($b, 0)[0];
    }

    /** @return array{0: mixed, 1: int} la valeur, et la position qui la suit */
    protected static function cborItem(string $b, int $p): array
    {
        if ($p >= strlen($b)) {
            throw new \DomainException('Réponse du téléphone tronquée.');
        }
        $o = ord($b[$p++]);
        $majeur = $o >> 5;
        $info = $o & 0x1f;
        if ($majeur === 7) {
            return match ($info) {
                20 => [false, $p],
                21 => [true, $p],
                22, 23 => [null, $p],
                26 => [unpack('G', substr($b, $p, 4))[1], $p + 4],
                27 => [unpack('E', substr($b, $p, 8))[1], $p + 8],
                default => throw new \DomainException('Réponse du téléphone non prise en charge.'),
            };
        }
        if ($info < 24) {
            $n = $info;
        } elseif ($info <= 27) {
            $t = 1 << ($info - 24);
            if ($p + $t > strlen($b)) {
                throw new \DomainException('Réponse du téléphone tronquée.');
            }
            $n = 0;
            for ($i = 0; $i < $t; $i++) {
                $n = ($n << 8) | ord($b[$p + $i]);
            }
            $p += $t;
        } else {
            throw new \DomainException('Réponse du téléphone non prise en charge.');
        }

        switch ($majeur) {
            case 0:
                return [$n, $p];
            case 1:
                return [-1 - $n, $p];
            case 2:
            case 3:
                if ($p + $n > strlen($b)) {
                    throw new \DomainException('Réponse du téléphone tronquée.');
                }

                return [substr($b, $p, $n), $p + $n];
            case 4:
                $l = [];
                for ($i = 0; $i < $n; $i++) {
                    [$valeur, $p] = self::cborItem($b, $p);
                    $l[] = $valeur;
                }

                return [$l, $p];
            case 5:
                $m = [];
                for ($i = 0; $i < $n; $i++) {
                    [$cle, $p] = self::cborItem($b, $p);
                    [$valeur, $p] = self::cborItem($b, $p);
                    if (! is_int($cle) && ! is_string($cle)) {
                        throw new \DomainException('Réponse du téléphone non prise en charge.');
                    }
                    $m[$cle] = $valeur;
                }

                return [$m, $p];
            default: // 6 : une étiquette, on lit ce qu'elle porte
                return self::cborItem($b, $p);
        }
    }

    /* ================= base64url ================= */

    public static function b64u(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function deb64u(string $s): string
    {
        $s = strtr($s, '-_', '+/');
        $d = base64_decode($s.str_repeat('=', (4 - strlen($s) % 4) % 4), true);

        return $d === false ? '' : $d;
    }
}
