<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Solana, sans bibliothèque extérieure (29 sept. 2026).
 *
 *  - Clés : Ed25519 (libsodium, déjà dans PHP). L'adresse est la clé publique
 *    (32 octets) en Base58.
 *  - Montants : en lamports (1 SOL = 10^9 lamports), des entiers.
 *  - Transaction : un virement du « System Program », message à l'ancienne
 *    forme, signé par libsodium ; la signature est vérifiée avant l'envoi.
 *  - Réseau : les nœuds publics (JSON-RPC), l'un après l'autre, au niveau
 *    « finalized » (irréversible) pour tout ce qui crédite.
 */
class Solana
{
    /** 1 SOL = 1 000 000 000 lamports. */
    public const LAMPORTS = 1_000_000_000;

    /** Le prix d'une signature (un virement simple) : 5 000 lamports. */
    public const FRAIS_SIGNATURE = 5000;

    /** Un compte neuf doit recevoir au moins la réserve de « rente » (0,00089088 SOL). */
    public const RENTE_MINIMUM = 890_880;

    /** Le System Program : 32 octets nuls (« 11111111111111111111111111111111 »). */
    public const SYSTEME = "\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0\0";

    public const NOEUDS = [
        'https://api.mainnet-beta.solana.com',
        'https://solana-rpc.publicnode.com',
    ];

    // ------------------------------------------------------------------ Clés, adresses

    /** Une paire de clés neuve : [adresse Base58, clé secrète (64 octets bruts)]. */
    public static function nouvelleCle(): array
    {
        $paire = sodium_crypto_sign_keypair();

        return [self::base58(sodium_crypto_sign_publickey($paire)), sodium_crypto_sign_secretkey($paire)];
    }

    /** L'adresse d'une clé secrète (64 octets : graine + clé publique). */
    public static function adresseDeCle(string $secret64): ?string
    {
        return strlen($secret64) === 64 ? self::base58(substr($secret64, 32)) : null;
    }

    /** 32 octets en Base58, et rien d'autre. */
    public static function adresseValide(string $adresse): bool
    {
        if (! preg_match('/^[1-9A-HJ-NP-Za-km-z]{32,44}$/', $adresse)) {
            return false;
        }
        $o = self::base58decode($adresse);

        return $o !== null && strlen($o) === 32;
    }

    /** lamports → SOL (6 décimales vers le bas). */
    public static function enSol(int $lamports): float
    {
        return floor($lamports / 1000) / 1_000_000;
    }

    public static function enLamports(float $sol): int
    {
        return (int) round($sol * self::LAMPORTS);
    }

    // ------------------------------------------------------------------ Réseau

    /** Un appel JSON-RPC, nœud après nœud ; null si aucun ne répond. */
    public static function appel(string $methode, array $params = []): mixed
    {
        foreach (self::NOEUDS as $url) {
            try {
                $r = Http::timeout(12)->withHeaders(['User-Agent' => 'TchinServeur/1.0'])
                    ->post($url, ['jsonrpc' => '2.0', 'id' => 1, 'method' => $methode, 'params' => $params]);
            } catch (\Throwable) {
                continue;
            }
            if (! $r->successful()) {
                continue;
            }
            $j = $r->json();
            if (is_array($j) && array_key_exists('result', $j)) {
                return $j['result'];
            }
            if (is_array($j) && isset($j['error'])) {
                return ['erreur' => (string) ($j['error']['message'] ?? 'erreur')];
            }
        }

        return null;
    }

    /** Le solde (finalisé) d'une adresse, en lamports ; null si le réseau ne répond pas. */
    public static function solde(string $adresse, string $engagement = 'finalized'): ?int
    {
        $r = self::appel('getBalance', [$adresse, ['commitment' => $engagement]]);

        return is_array($r) && isset($r['value']) ? (int) $r['value'] : null;
    }

    /**
     * Les virements de SOL reçus par cette adresse, du plus récent au plus ancien :
     * [[signature, lamports, expéditeur], …] ; null si le réseau ne répond pas.
     * Chaque transaction réussie où le solde de l'adresse MONTE compte pour cette
     * hausse (virement simple ou venu d'un programme) ; ses propres envois (le
     * solde baisse) et les échecs ne comptent pas. `ignorer` : signatures déjà vues.
     * Transactions « legacy », v0 et v1 (la v1 existe sur le réseau depuis 2026).
     */
    public static function recus(string $adresse, string $engagement = 'finalized', array $ignorer = [], int $limite = 25): ?array
    {
        $sigs = self::appel('getSignaturesForAddress', [$adresse, ['limit' => $limite, 'commitment' => $engagement]]);
        if (! is_array($sigs) || isset($sigs['erreur'])) {
            return null;
        }
        $liste = [];
        foreach ($sigs as $s) {
            $sig = (string) ($s['signature'] ?? '');
            if ($sig === '' || ! empty($s['err']) || in_array($sig, $ignorer, true)) {
                continue;
            }
            $t = self::appel('getTransaction', [$sig, ['encoding' => 'json', 'commitment' => $engagement, 'maxSupportedTransactionVersion' => 1]]);
            if (! is_array($t) || isset($t['erreur']) || ! isset($t['meta'])) {
                return null; // on réessaiera : rien ne doit être sauté
            }
            if (! empty($t['meta']['err'])) {
                continue;
            }
            $cles = array_merge($t['transaction']['message']['accountKeys'] ?? [],
                $t['meta']['loadedAddresses']['writable'] ?? [], $t['meta']['loadedAddresses']['readonly'] ?? []);
            $i = array_search($adresse, $cles, true);
            if ($i === false) {
                continue;
            }
            $hausse = (int) ($t['meta']['postBalances'][$i] ?? 0) - (int) ($t['meta']['preBalances'][$i] ?? 0);
            if ($hausse > 0) {
                $liste[] = [$sig, $hausse, (string) ($cles[0] ?? '') ?: null];
            }
        }

        return $liste;
    }

    // ------------------------------------------------------------------ Transaction

    /**
     * Envoie `lamports` de l'adresse de cette clé vers `vers` : [ok, signature, message].
     * La signature est vérifiée avant l'envoi.
     */
    public static function virer(string $secret64, string $vers, int $lamports): array
    {
        $de = self::adresseDeCle($secret64);
        $versOctets = self::adresseValide($vers) ? self::base58decode($vers) : null;
        if (! $de || $versOctets === null || $lamports <= 0 || $de === $vers) {
            return [false, null, 'Virement invalide.'];
        }
        $bh = self::appel('getLatestBlockhash', [['commitment' => 'finalized']]);
        $hash = is_array($bh) ? ($bh['value']['blockhash'] ?? null) : null;
        $hashOctets = $hash ? self::base58decode($hash) : null;
        if ($hashOctets === null || strlen($hashOctets) !== 32) {
            return [false, null, 'Le réseau ne répond pas.'];
        }
        $message = self::messageVirement(substr($secret64, 32), $versOctets, $lamports, $hashOctets);
        $signature = sodium_crypto_sign_detached($message, $secret64);
        if (! sodium_crypto_sign_verify_detached($signature, $message, substr($secret64, 32))) {
            return [false, null, 'Signature non vérifiée.'];
        }
        $tx = self::compact(1).$signature.$message;
        $r = self::appel('sendTransaction', [base64_encode($tx), ['encoding' => 'base64', 'preflightCommitment' => 'confirmed']]);
        if (is_string($r) && $r !== '') {
            return [true, $r, null];
        }

        return [false, self::base58($signature), is_array($r) ? ($r['erreur'] ?? 'refusée') : 'Le réseau ne répond pas.'];
    }

    /**
     * Un virement de SOL signé mais PAS envoyé (retraits, 30 sept. 2026) : [transaction en
     * base64, signature Base58, dernière hauteur de bloc où elle peut passer] ; null si
     * c'est impossible (clé, adresse, réseau muet). On note la signature AVANT d'envoyer.
     */
    public static function preparerVirement(string $secret64, string $vers, int $lamports): ?array
    {
        $de = self::adresseDeCle($secret64);
        $versOctets = self::adresseValide($vers) ? self::base58decode($vers) : null;
        if (! $de || $versOctets === null || $lamports <= 0 || $de === $vers) {
            return null;
        }
        $bh = self::appel('getLatestBlockhash', [['commitment' => 'finalized']]);
        $hash = is_array($bh) ? ($bh['value']['blockhash'] ?? null) : null;
        $hauteur = is_array($bh) ? (int) ($bh['value']['lastValidBlockHeight'] ?? 0) : 0;
        $hashOctets = $hash ? self::base58decode($hash) : null;
        if ($hashOctets === null || strlen($hashOctets) !== 32 || $hauteur <= 0) {
            return null;
        }
        $message = self::messageVirement(substr($secret64, 32), $versOctets, $lamports, $hashOctets);
        $signature = sodium_crypto_sign_detached($message, $secret64);
        if (! sodium_crypto_sign_verify_detached($signature, $message, substr($secret64, 32))) {
            return null;
        }

        return [base64_encode(self::compact(1).$signature.$message), self::base58($signature), $hauteur];
    }

    /** Envoie une transaction signée : [ok, message, refusée pour de bon]. Sans réponse : rien n'est sûr. */
    public static function envoyerBrut(string $base64): array
    {
        $r = self::appel('sendTransaction', [$base64, ['encoding' => 'base64', 'preflightCommitment' => 'confirmed']]);
        if (is_string($r) && $r !== '') {
            return [true, null, false];
        }
        if (is_array($r) && isset($r['erreur'])) {
            $m = (string) $r['erreur'];
            // Déjà reçue par le réseau : elle est bien partie.
            return stripos($m, 'already been processed') !== false ? [true, null, false] : [false, $m, true];
        }

        return [false, 'Le réseau ne répond pas.', false];
    }

    /** Ce que le réseau sait d'une signature : 'inconnue', 'confirmee', 'finalisee', 'echouee' ; null s'il ne répond pas. */
    public static function etatSignature(string $signature): ?string
    {
        $r = self::appel('getSignatureStatuses', [[$signature], ['searchTransactionHistory' => true]]);
        if (! is_array($r) || isset($r['erreur'])) {
            return null;
        }
        $s = $r['value'][0] ?? null;
        if (! $s) {
            return 'inconnue';
        }
        if (! empty($s['err'])) {
            return 'echouee';
        }

        return ($s['confirmationStatus'] ?? '') === 'finalized' ? 'finalisee' : 'confirmee';
    }

    /** La hauteur de bloc actuelle (confirmée) ; null si le réseau ne répond pas. */
    public static function hauteurBloc(): ?int
    {
        $r = self::appel('getBlockHeight', [['commitment' => 'confirmed']]);

        return is_int($r) ? $r : null;
    }

    /** Le compte existe-t-il (il a des lamports) ? null si le réseau ne répond pas. */
    public static function compteExiste(string $adresse): ?bool
    {
        $r = self::appel('getBalance', [$adresse, ['commitment' => 'confirmed']]);

        return is_array($r) && isset($r['value']) ? (int) $r['value'] > 0 : null;
    }

    /** Ce qu'une adresse vide doit recevoir au moins (réserve de rente), en lamports ; lu au plus une fois par heure. */
    public static function renteMinimum(): int
    {
        return (int) \Illuminate\Support\Facades\Cache::remember('sol_rente_minimum', 3600, function () {
            $r = self::appel('getMinimumBalanceForRentExemption', [0]);

            return is_int($r) && $r > 0 ? $r : self::RENTE_MINIMUM;
        });
    }

    /** Le sort d'une signature : 'finalise', 'echoue', 'attente' ; null si le réseau ne répond pas. */
    public static function statut(string $signature): ?string
    {
        $r = self::appel('getSignatureStatuses', [[$signature], ['searchTransactionHistory' => true]]);
        if (! is_array($r) || isset($r['erreur'])) {
            return null;
        }
        $s = $r['value'][0] ?? null;
        if (! $s) {
            return 'attente';
        }
        if (! empty($s['err'])) {
            return 'echoue';
        }

        return ($s['confirmationStatus'] ?? '') === 'finalized' ? 'finalise' : 'attente';
    }

    /** Le message (ancienne forme) d'un virement de SOL : 1 signataire, System Program en lecture seule. */
    public static function messageVirement(string $dePub32, string $versPub32, int $lamports, string $blockhash32): string
    {
        $donnees = pack('V', 2).pack('P', $lamports); // Transfer (2), u64 petit-boutiste

        return "\x01\x00\x01"
            .self::compact(3).$dePub32.$versPub32.self::SYSTEME
            .$blockhash32
            .self::compact(1)."\x02".self::compact(2)."\x00\x01".self::compact(strlen($donnees)).$donnees;
    }

    /** L'entier « compact-u16 » de Solana (7 bits par octet). */
    public static function compact(int $n): string
    {
        $o = '';
        do {
            $b = $n & 0x7F;
            $n >>= 7;
            $o .= chr($n ? $b | 0x80 : $b);
        } while ($n);

        return $o;
    }

    // ------------------------------------------------------------------ Base58

    private const ALPHABET = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';

    public static function base58(string $octets): string
    {
        $chiffres = array_values(unpack('C*', $octets));
        $sortie = '';
        // Que des zéros : seulement les « 1 » de tête (le System Program = 32 « 1 »).
        while ($chiffres && max($chiffres) > 0) {
            $reste = 0;
            $quotient = [];
            foreach ($chiffres as $c) {
                $acc = $reste * 256 + $c;
                $q = intdiv($acc, 58);
                $reste = $acc % 58;
                if ($quotient || $q) {
                    $quotient[] = $q;
                }
            }
            $sortie = self::ALPHABET[$reste].$sortie;
            $chiffres = $quotient;
        }
        for ($i = 0; $i < strlen($octets) && $octets[$i] === "\x00"; $i++) {
            $sortie = '1'.$sortie;
        }

        return $sortie;
    }

    public static function base58decode(string $texte): ?string
    {
        $octets = [];
        foreach (str_split($texte) as $car) {
            $v = strpos(self::ALPHABET, $car);
            if ($v === false) {
                return null;
            }
            $retenue = $v;
            for ($i = count($octets) - 1; $i >= 0; $i--) {
                $retenue += $octets[$i] * 58;
                $octets[$i] = $retenue & 0xFF;
                $retenue >>= 8;
            }
            while ($retenue) {
                array_unshift($octets, $retenue & 0xFF);
                $retenue >>= 8;
            }
        }
        $zeros = strspn($texte, '1');

        return str_repeat("\x00", $zeros).($octets ? pack('C*', ...$octets) : '');
    }
}
