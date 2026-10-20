<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * BNB Chain (BNB Smart Chain, chainId 56), sans bibliothèque extérieure (29 sept. 2026).
 *
 *  - Adresse du client : la MÊME clé que son adresse TRON (App\Support\Tron). Les
 *    deux sont les 20 derniers octets du Keccak-256 de la clé publique : « 41… »
 *    en Base58 pour TRON, « 0x… » (casse de contrôle EIP-55) pour BNB Chain.
 *  - Montants : en wei (1 BNB = 10^18 wei), en chaînes décimales (bcmath).
 *  - Transaction : ancienne forme EIP-155 (RLP), signée par App\Support\Secp256k1 ;
 *    chaque signature est vérifiée (clé récupérée = expéditeur) avant l'envoi.
 *  - Réseau : les nœuds publics de BNB Chain (JSON-RPC), l'un après l'autre.
 */
class Bsc
{
    public const CHAIN_ID = 56;

    /** 1 BNB = 10^18 wei. */
    public const WEI = '1000000000000000000';

    /** Un virement de BNB : 21 000 unités de gaz. */
    public const GAZ_VIREMENT = 21000;

    public const NOEUDS = [
        'https://bsc-dataseed.binance.org',
        'https://bsc-dataseed1.defibit.io',
        'https://bsc-rpc.publicnode.com',
    ];

    // ------------------------------------------------------------------ Adresses

    /** L'adresse BNB Chain qui partage la clé de cette adresse TRON ; null si l'adresse est fausse. */
    public static function depuisTron(string $tron): ?string
    {
        $hex = Tron::adresseEnHex($tron);

        return $hex ? self::checksum('0x'.substr($hex, 2)) : null;
    }

    /** L'adresse d'une clé privée PEM (secp256k1, comme celles des adresses TRON). */
    public static function adresseDeCle(string $pem): ?string
    {
        $d = self::scalaire($pem);

        return $d === null ? null : self::depuisPublique(Secp256k1::publique($d));
    }

    public static function depuisPublique(string $xy64): string
    {
        return self::checksum('0x'.substr(bin2hex(Tron::keccak256($xy64)), 24));
    }

    /** La casse de contrôle (EIP-55). */
    public static function checksum(string $adresse): string
    {
        $a = strtolower(substr($adresse, 2));
        $h = bin2hex(Tron::keccak256($a));
        $o = '0x';
        for ($i = 0; $i < 40; $i++) {
            $o .= hexdec($h[$i]) >= 8 ? strtoupper($a[$i]) : $a[$i];
        }

        return $o;
    }

    /** « 0x » + 40 hexadécimaux, et la bonne casse si elle est mélangée. */
    public static function adresseValide(string $adresse): bool
    {
        if (! preg_match('/^0x[0-9a-fA-F]{40}$/', $adresse)) {
            return false;
        }
        $corps = substr($adresse, 2);
        if ($corps === strtolower($corps) || $corps === strtoupper($corps)) {
            return true;
        }

        return self::checksum($adresse) === $adresse;
    }

    /** Les 32 octets de la clé privée d'un PEM secp256k1 ; null s'il est illisible. */
    private static function scalaire(string $pem): ?string
    {
        $cle = @openssl_pkey_get_private($pem);
        $d = $cle ? (openssl_pkey_get_details($cle)['ec']['d'] ?? null) : null;

        return is_string($d) ? str_pad($d, 32, "\0", STR_PAD_LEFT) : null;
    }

    // ------------------------------------------------------------------ Montants

    /** wei (chaîne) → BNB (float, 6 décimales vers le bas). */
    public static function enBnb(string $wei): float
    {
        return (float) bcdiv($wei, self::WEI, 6);
    }

    /** BNB → wei (chaîne). */
    public static function enWei(float|string $bnb): string
    {
        return bcmul(number_format((float) $bnb, 8, '.', ''), self::WEI, 0);
    }

    // ------------------------------------------------------------------ Réseau

    /** Un appel JSON-RPC, nœud après nœud ; null si aucun ne répond (ou si la réponse est vide). */
    public static function appel(string $methode, array $params = []): mixed
    {
        return self::reponse($methode, $params)[1];
    }

    /** [un nœud a répondu ?, résultat] : distingue « pas de réponse » de « réponse vide » (reçu pas encore là). */
    public static function reponse(string $methode, array $params = []): array
    {
        foreach (self::NOEUDS as $url) {
            try {
                $r = Http::timeout(10)->withHeaders(['User-Agent' => 'TchinServeur/1.0'])
                    ->post($url, ['jsonrpc' => '2.0', 'id' => 1, 'method' => $methode, 'params' => $params]);
            } catch (\Throwable) {
                continue;
            }
            if (! $r->successful()) {
                continue;
            }
            $j = $r->json();
            if (is_array($j) && array_key_exists('result', $j)) {
                return [true, $j['result']];
            }
            if (is_array($j) && isset($j['error'])) {
                return [true, ['erreur' => (string) ($j['error']['message'] ?? 'erreur')]];
            }
        }

        return [false, null];
    }

    /** Le numéro du dernier bloc finalisé (irréversible) ; null si le réseau ne répond pas. */
    public static function blocFinalise(): ?int
    {
        $b = self::appel('eth_getBlockByNumber', ['finalized', false]);

        return is_array($b) && isset($b['number']) ? (int) hexdec($b['number']) : null;
    }

    /** Le solde d'une adresse, en wei, à un bloc (numéro) ou « latest » ; null si le réseau ne répond pas. */
    public static function solde(string $adresse, int|string $bloc = 'latest'): ?string
    {
        $r = self::appel('eth_getBalance', [$adresse, is_int($bloc) ? '0x'.dechex($bloc) : $bloc]);

        return is_string($r) && str_starts_with($r, '0x') ? Secp256k1::dec(substr($r, 2)) : null;
    }

    public static function nonce(string $adresse): ?int
    {
        $r = self::appel('eth_getTransactionCount', [$adresse, 'pending']);

        return is_string($r) && str_starts_with($r, '0x') ? (int) hexdec($r) : null;
    }

    /** Le prix du gaz du moment, en wei (au moins 0,05 gwei, le plancher de BNB Chain). */
    public static function prixGaz(): ?string
    {
        $r = self::appel('eth_gasPrice');
        if (! is_string($r) || ! str_starts_with($r, '0x')) {
            return null;
        }
        $p = Secp256k1::dec(substr($r, 2));

        return bccomp($p, '50000000') < 0 ? '50000000' : $p;
    }

    /** Le reçu d'une transaction : [bloc, statut 1/0, frais en wei] ; [] pas encore minée ; null réseau muet. */
    public static function recu(string $hash): ?array
    {
        [$repondu, $r] = self::reponse('eth_getTransactionReceipt', [$hash]);
        if (! $repondu || (is_array($r) && isset($r['erreur']))) {
            return null;
        }
        if (! is_array($r) || ! isset($r['blockNumber'])) {
            return [];
        }
        $prix = Secp256k1::dec(substr((string) ($r['effectiveGasPrice'] ?? '0x0'), 2));
        $gaz = Secp256k1::dec(substr((string) ($r['gasUsed'] ?? '0x0'), 2));

        return [(int) hexdec($r['blockNumber']), (int) hexdec((string) ($r['status'] ?? '0x0')), bcmul($prix, $gaz)];
    }

    // ------------------------------------------------------------------ Transaction

    /**
     * Un virement de BNB signé (EIP-155), prêt à envoyer : [hex brut « 0x… », hash].
     * La signature est vérifiée : la clé récupérée doit donner l'adresse de départ.
     */
    public static function virementSigne(string $pem, string $vers, string $valeurWei, int $nonce, string $prixGaz, int $gaz = self::GAZ_VIREMENT, int $chainId = self::CHAIN_ID): array
    {
        $d = self::scalaire($pem);
        if ($d === null || ! self::adresseValide($vers)) {
            throw new \RuntimeException('Clé ou adresse invalide.');
        }
        $de = self::depuisPublique(Secp256k1::publique($d));
        $champs = [self::entier((string) $nonce), self::entier($prixGaz), self::entier((string) $gaz), hex2bin(substr(strtolower($vers), 2)), self::entier($valeurWei), ''];
        $aSigner = Tron::keccak256(self::rlp(array_merge($champs, [self::entier((string) $chainId), '', ''])));
        [$r, $s, $recid] = Secp256k1::signer($aSigner, $d);
        $cle = Secp256k1::recuperer($aSigner, $r, $s, $recid);
        if ($cle === null || self::depuisPublique($cle) !== $de) {
            throw new \RuntimeException('Signature non vérifiée.');
        }
        $v = $recid + 35 + 2 * $chainId;
        $brut = self::rlp(array_merge($champs, [self::entier((string) $v), self::entier(Secp256k1::dec($r)), self::entier(Secp256k1::dec($s))]));

        return ['0x'.bin2hex($brut), '0x'.bin2hex(Tron::keccak256($brut))];
    }

    /**
     * Envoie une transaction signée : [ok, hash, message d'erreur, refusée pour de bon].
     * Sans réponse du réseau, rien n'est sûr : elle a pu partir (le reçu le dira).
     */
    public static function envoyer(string $brut): array
    {
        $r = self::appel('eth_sendRawTransaction', [$brut]);
        if (is_string($r) && str_starts_with($r, '0x')) {
            return [true, $r, null, false];
        }
        if (is_array($r) && isset($r['erreur'])) {
            $m = (string) $r['erreur'];
            // « déjà connue » : elle est bien partie.
            return str_contains(strtolower($m), 'already known') ? [true, null, null, false] : [false, null, $m, true];
        }

        return [false, null, 'Le réseau ne répond pas.', false];
    }

    /** Une adresse de contrat (du code à cette adresse) ? null si le réseau ne répond pas. */
    public static function estContrat(string $adresse): ?bool
    {
        $r = self::appel('eth_getCode', [$adresse, 'latest']);

        return is_string($r) ? ! in_array(strtolower($r), ['0x', '0x0'], true) : null;
    }

    /** Le nombre de transactions MINÉES de l'adresse (prochain nonce confirmé) ; null si le réseau ne répond pas. */
    public static function nonceMine(string $adresse): ?int
    {
        $r = self::appel('eth_getTransactionCount', [$adresse, 'latest']);

        return is_string($r) && str_starts_with($r, '0x') ? (int) hexdec($r) : null;
    }

    /** Un entier (décimal) en octets, sans zéro devant (0 → chaîne vide), pour le RLP. */
    public static function entier(string $dec): string
    {
        $h = Secp256k1::hex($dec, 0);
        if ($h === '') {
            return '';
        }

        return hex2bin(strlen($h) % 2 ? '0'.$h : $h);
    }

    /** RLP : une chaîne d'octets, ou une liste (tableau) de chaînes/listes. */
    public static function rlp(string|array $v): string
    {
        if (is_array($v)) {
            $corps = implode('', array_map([self::class, 'rlp'], $v));

            return self::longueur(strlen($corps), 0xc0).$corps;
        }
        if (strlen($v) === 1 && ord($v) < 0x80) {
            return $v;
        }

        return self::longueur(strlen($v), 0x80).$v;
    }

    private static function longueur(int $n, int $base): string
    {
        if ($n <= 55) {
            return chr($base + $n);
        }
        $o = hex2bin(strlen(dechex($n)) % 2 ? '0'.dechex($n) : dechex($n));

        return chr($base + 55 + strlen($o)).$o;
    }
}
