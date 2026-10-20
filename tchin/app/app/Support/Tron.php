<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Le TRON, sans bibliothèque extérieure : une adresse neuve par dépôt, et la
 * signature du rapatriement vers le portefeuille principal de Tchin.
 *
 *  - Clés : OpenSSL (courbe secp256k1, celle de TRON).
 *  - Adresse : 0x41 + les 20 derniers octets du Keccak-256 de la clé publique,
 *    en Base58Check (« T… »). Keccak-256 est écrit ici : ce n'est PAS le
 *    SHA3-256 de PHP (même famille, bourrage différent).
 *  - Signature : ECDSA sur le txID (sha256 du raw_data), r‖s‖v. Le « v » (0 ou
 *    1) n'est pas donné par OpenSSL : le nœud le vérifie, on essaie l'autre s'il
 *    refuse (voir App\Services\DepotCrypto::diffuser).
 *  - Réseau : l'API publique TronGrid (clé facultative, réglage
 *    « trongrid_api_key »).
 *
 * Vérifié le 25 sept. 2026 contre des valeurs connues : Keccak-256 de « » et de
 * « abc », et l'adresse de la clé privée 0x46…46 (exemple de l'EIP-155).
 */
class Tron
{
    public const API = 'https://api.trongrid.io';

    /** 1 TRX = 1 000 000 sun. */
    public const SUN = 1_000_000;

    /** Ce que coûte un virement TRX quand l'adresse n'a plus de bande passante gratuite (≈ 268 octets × 1 000 sun). */
    public const FRAIS_ENVOI_SUN = 268_000;

    /** La bande passante gratuite d'une adresse : 600 points, qui se reconstituent en 24 h. */
    public const BANDE_PASSANTE_JOUR = 600;

    /** Le contrat officiel de l'USDT sur TRON (TRC-20), 6 décimales : 1 USDT = 1 000 000 unités. */
    public const USDT = 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t';

    public const USDT_UNITE = 1_000_000;

    /**
     * Le plafond d'énergie brûlée qu'accepte un virement d'USDT : 100 TRX (un virement
     * en coûte ≈ 6,4 TRX vers une adresse qui a déjà de l'USDT, ≈ 13 TRX sinon,
     * mesuré le 28 sept. 2026) ; au-delà, le réseau refuse au lieu de tout prendre.
     */
    public const USDT_FEE_LIMIT = 100_000_000;

    // ------------------------------------------------------------------ Clés

    /**
     * Une paire de clés neuve : [adresse T…, clé privée PEM].
     */
    public static function nouvelleCle(): array
    {
        $cle = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'secp256k1']);
        if (! $cle) {
            throw new \RuntimeException('OpenSSL ne sait pas créer de clé secp256k1.');
        }
        openssl_pkey_export($cle, $pem);
        $ec = openssl_pkey_get_details($cle)['ec'];

        return [self::adresseDepuisPublique(self::gauche($ec['x']).self::gauche($ec['y'])), $pem];
    }

    /**
     * Une clé privée brute (64 caractères hexadécimaux, celle qu'affiche un
     * portefeuille comme TronLink) → PEM « EC PRIVATE KEY » (SEC1, secp256k1),
     * le format que signer() attend ; null si ce n'est pas une clé.
     */
    public static function cleDepuisHex(string $hex): ?string
    {
        $hex = strtolower(preg_replace('/\s+/', '', $hex));
        if (str_starts_with($hex, '0x')) {
            $hex = substr($hex, 2);
        }
        if (! preg_match('/^[0-9a-f]{64}$/', $hex) || trim($hex, '0') === '') {
            return null;
        }
        // SEQUENCE { INTEGER 1, OCTET STRING d, [0] OID secp256k1 }
        $der = hex2bin('302e0201010420'.$hex.'a00706052b8104000a');
        $pem = "-----BEGIN EC PRIVATE KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END EC PRIVATE KEY-----\n";

        return openssl_pkey_get_private($pem) ? $pem : null;
    }

    /** L'adresse T… d'une clé privée PEM ; null si la clé est illisible. */
    public static function adresseDeCle(string $pem): ?string
    {
        $cle = @openssl_pkey_get_private($pem);
        $ec = $cle ? (openssl_pkey_get_details($cle)['ec'] ?? null) : null;
        if (! isset($ec['x'], $ec['y'])) {
            return null;
        }

        return self::adresseDepuisPublique(self::gauche($ec['x']).self::gauche($ec['y']));
    }

    /** L'adresse d'une clé publique non compressée (x‖y, 64 octets, sans le 0x04). */
    public static function adresseDepuisPublique(string $xy): string
    {
        if (strlen($xy) === 65 && $xy[0] === "\x04") {
            $xy = substr($xy, 1);
        }

        return self::base58check("\x41".substr(self::keccak256($xy), 12, 20));
    }

    /** Une adresse T… bien formée (préfixe 0x41 et somme de contrôle justes) ? */
    public static function adresseValide(string $adresse): bool
    {
        $octets = self::base58decode($adresse);
        if ($octets === null || strlen($octets) !== 25 || $octets[0] !== "\x41") {
            return false;
        }

        return substr(hash('sha256', hash('sha256', substr($octets, 0, 21), true), true), 0, 4) === substr($octets, 21);
    }

    // ------------------------------------------------------------------ Signature

    /**
     * La signature d'une transaction TronGrid (raw_data_hex) : r‖s‖v en hexa, v = 0
     * ou 1. Le txID est le sha256 de raw_data : OpenSSL le calcule et le signe.
     */
    public static function signer(string $rawDataHex, string $pem, int $v = 0): string
    {
        if (! openssl_sign(hex2bin($rawDataHex), $der, $pem, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Signature impossible.');
        }
        [$r, $s] = self::derVersRs($der);

        return bin2hex($r.$s.chr($v));
    }

    /** DER (SEQUENCE { INTEGER r, INTEGER s }) → r et s sur 32 octets. */
    private static function derVersRs(string $der): array
    {
        $i = 2;
        if (ord($der[1]) & 0x80) {
            $i += ord($der[1]) & 0x7F;
        }
        $lire = function () use ($der, &$i) {
            $i++; // 0x02
            $l = ord($der[$i++]);
            $n = substr($der, $i, $l);
            $i += $l;

            return self::gauche(ltrim($n, "\x00"));
        };
        $r = $lire();
        $s = $lire();

        return [$r, $s];
    }

    // ------------------------------------------------------------------ Réseau

    /** Le solde CONFIRMÉ (bloc solidifié) d'une adresse, en sun ; null si le réseau ne répond pas. */
    public static function soldeConfirme(string $adresse): ?int
    {
        $r = self::appel('/walletsolidity/getaccount', ['address' => $adresse, 'visible' => true]);
        if ($r === null) {
            return null;
        }

        return (int) ($r['balance'] ?? 0);
    }

    /**
     * Le compte existe-t-il sur le réseau (déjà activé) ? true / false ; null si
     * le réseau ne répond pas. Un virement vers une adresse jamais activée coûte
     * 1,1 TRX de plus à l'expéditeur (activation).
     */
    public static function compteActive(string $adresse): ?bool
    {
        $r = self::appel('/wallet/getaccount', ['address' => $adresse, 'visible' => true]);
        if ($r === null) {
            return null;
        }

        return isset($r['address']) || isset($r['create_time']) || isset($r['balance']);
    }

    /**
     * La bande passante GRATUITE encore libre d'une adresse, en points ; un virement
     * TRX en consomme ≈ 268 (au-delà, le réseau prend 0,268 TRX). L'usage se
     * résorbe en 24 h. Null si le réseau ne répond pas.
     */
    public static function bandePassanteLibre(string $adresse): ?int
    {
        $r = self::appel('/wallet/getaccount', ['address' => $adresse, 'visible' => true]);
        if ($r === null) {
            return null;
        }
        $utilise = (int) ($r['free_net_usage'] ?? 0);
        $depuis = (int) ($r['latest_consume_free_time'] ?? 0);
        if ($utilise > 0 && $depuis > 0) {
            $ecoule = max(0, (int) floor(microtime(true) * 1000) - $depuis);
            $utilise = (int) ceil($utilise * max(0, 1 - $ecoule / 86_400_000));
        }

        return max(0, self::BANDE_PASSANTE_JOUR - $utilise);
    }

    /** Le solde d'une adresse, blocs non encore confirmés compris, en sun ; null si le réseau ne répond pas. */
    public static function solde(string $adresse): ?int
    {
        $r = self::appel('/wallet/getaccount', ['address' => $adresse, 'visible' => true]);

        return $r === null ? null : (int) ($r['balance'] ?? 0);
    }

    /**
     * Le sort d'une transaction : [] tant qu'elle n'est dans aucun bloc ; sinon ce
     * que le nœud en sait (blockNumber, fee, result « FAILED » si refusée) ; null
     * si le réseau ne répond pas.
     */
    public static function infoTransaction(string $txid): ?array
    {
        return self::appel('/wallet/gettransactioninfobyid', ['value' => $txid]);
    }

    /** Le dernier virement TRX reçu et confirmé sur une adresse : [txid, montant en sun, expéditeur] ou null. */
    /**
     * Les virements TRX reçus par cette adresse — confirmés (par défaut) ou pas
     * encore — : [[txid, sun, expéditeur], …], du plus récent au plus ancien ;
     * null si le réseau ne répond pas. Ne comptent que les virements TRX réussis
     * VERS elle : ni ses propres envois (rapatriements), ni les jetons envoyés
     * en spam (TransferAssetContract).
     */
    public static function recus(string $adresse, bool $confirmes = true): ?array
    {
        $hex = strtolower((string) self::adresseEnHex($adresse));
        $params = ['only_to' => 'true', ($confirmes ? 'only_confirmed' : 'only_unconfirmed') => 'true', 'limit' => 200];
        $liste = [];
        for ($page = 0; $page < 5; $page++) {
            try {
                $r = Http::timeout(12)->withHeaders(self::entetes())->get(self::API.'/v1/accounts/'.$adresse.'/transactions', $params);
            } catch (\Throwable) {
                return null;
            }
            if (! $r->successful() || ! is_array($r->json('data'))) {
                return null;
            }
            foreach ($r->json('data') as $t) {
                $c = $t['raw_data']['contract'][0] ?? null;
                $v = $c['parameter']['value'] ?? [];
                if (($c['type'] ?? '') === 'TransferContract' && ($t['ret'][0]['contractRet'] ?? '') === 'SUCCESS'
                    && strtolower((string) ($v['to_address'] ?? '')) === $hex && (int) ($v['amount'] ?? 0) > 0
                    && ($confirmes || (int) ($t['blockNumber'] ?? 0) > 0)) { // pas encore confirmé : déjà dans un bloc
                    $liste[$t['txID']] = [$t['txID'], (int) $v['amount'], self::adresseDepuisHex($v['owner_address'] ?? '')];
                }
            }
            $suite = $r->json('meta.fingerprint');
            if (! $suite) {
                break;
            }
            $params['fingerprint'] = $suite;
        }

        return array_values($liste);
    }

    /**
     * Les virements d'un jeton TRC-20 (l'USDT par défaut) reçus par cette adresse —
     * confirmés (par défaut) ou pas encore — : [[txid, unités, expéditeur], …], du
     * plus récent au plus ancien ; null si le réseau ne répond pas. Seul le contrat
     * donné compte : les faux « USDT » d'autres contrats (spam) sont ignorés. Une
     * transaction qui en contient plusieurs vers l'adresse compte pour leur somme.
     */
    public static function recusJeton(string $adresse, string $contrat = self::USDT, bool $confirmes = true): ?array
    {
        $params = ['only_to' => 'true', ($confirmes ? 'only_confirmed' : 'only_unconfirmed') => 'true', 'limit' => 200, 'contract_address' => $contrat];
        $liste = [];
        for ($page = 0; $page < 5; $page++) {
            try {
                $r = Http::timeout(12)->withHeaders(self::entetes())->get(self::API.'/v1/accounts/'.$adresse.'/transactions/trc20', $params);
            } catch (\Throwable) {
                return null;
            }
            if (! $r->successful() || ! is_array($r->json('data'))) {
                return null;
            }
            foreach ($r->json('data') as $t) {
                $txid = (string) ($t['transaction_id'] ?? '');
                $valeur = (string) ($t['value'] ?? '0');
                if ($txid === '' || ($t['type'] ?? '') !== 'Transfer' || ($t['to'] ?? '') !== $adresse
                    || (! $confirmes && (int) ($t['block_timestamp'] ?? 0) <= 0) // pas encore confirmé : déjà dans un bloc
                    || ($t['token_info']['address'] ?? '') !== $contrat || ! ctype_digit($valeur) || strlen($valeur) > 15) {
                    continue;
                }
                $unites = (int) $valeur;
                if ($unites <= 0) {
                    continue;
                }
                $liste[$txid] = isset($liste[$txid])
                    ? [$txid, $liste[$txid][1] + $unites, $liste[$txid][2]]
                    : [$txid, $unites, (string) ($t['from'] ?? '') ?: null];
            }
            $suite = $r->json('meta.fingerprint');
            if (! $suite) {
                break;
            }
            $params['fingerprint'] = $suite;
        }

        return array_values($liste);
    }

    /**
     * L'énergie qu'un virement de jeton (l'USDT) de `de` vers `vers` consommerait,
     * simulée par le nœud (rien n'est envoyé) ; null si la simulation échoue (par
     * exemple `de` n'a pas assez de jetons) ou si le réseau ne répond pas.
     */
    public static function energieVirementJeton(string $de, string $vers, int $unites, string $contrat = self::USDT): ?int
    {
        $versHex = self::adresseEnHex($vers);
        if (! $versHex || $unites <= 0) {
            return null;
        }
        $r = self::appel('/wallet/triggerconstantcontract', [
            'owner_address' => $de, 'contract_address' => $contrat, 'visible' => true,
            'function_selector' => 'transfer(address,uint256)', 'parameter' => self::parametresTransfert($versHex, $unites),
        ]);
        if (! is_array($r) || ! ($r['result']['result'] ?? false) || ! isset($r['energy_used'])) {
            return null;
        }
        // Un virement qui ÉCHOUE dans la simulation (le portefeuille qui paie n'a pas assez d'USDT,
        // 2 oct. 2026 : 8 624 d'énergie au lieu de ≈ 64 000) ne dit rien du vrai coût : null, et
        // l'appelant prend le coût connu (adresse qui a déjà de l'USDT ou non).
        $ret = (string) ($r['transaction']['ret'][0]['ret'] ?? '');
        $res = (string) ($r['constant_result'][0] ?? '');
        if ($ret === 'REVERT' || ltrim($res, '0') !== '1' || (int) $r['energy_used'] < 20_000) {
            return null;
        }

        return (int) $r['energy_used'];
    }

    /** Le prix d'une unité d'énergie brûlée, en sun (paramètre getEnergyFee du réseau, 100 le 29 sept. 2026) ; lu au plus une fois par heure. */
    public static function prixEnergie(): int
    {
        return (int) \Illuminate\Support\Facades\Cache::remember('tron_prix_energie', 3600, function () {
            try {
                $r = Http::timeout(12)->withHeaders(self::entetes())->get(self::API.'/wallet/getchainparameters');
                foreach ((array) $r->json('chainParameter') as $p) {
                    if (($p['key'] ?? '') === 'getEnergyFee' && (int) ($p['value'] ?? 0) > 0) {
                        return (int) $p['value'];
                    }
                }
            } catch (\Throwable) {
            }

            return 100;
        });
    }

    /** Le solde d'un jeton TRC-20 (l'USDT par défaut) d'une adresse, en unités ; null si le réseau ne répond pas. */
    public static function soldeJeton(string $adresse, string $contrat = self::USDT): ?int
    {
        $hex = self::adresseEnHex($adresse);
        if (! $hex) {
            return null;
        }
        $r = self::appel('/wallet/triggerconstantcontract', [
            'owner_address' => $adresse, 'contract_address' => $contrat, 'visible' => true,
            'function_selector' => 'balanceOf(address)', 'parameter' => str_pad(substr($hex, 2), 64, '0', STR_PAD_LEFT),
        ]);
        $sortie = $r['constant_result'][0] ?? null;
        if (! is_string($sortie) || ! ctype_xdigit($sortie)) {
            return null;
        }
        $v = ltrim(substr($sortie, -32), '0');

        return $v === '' ? 0 : (int) hexdec($v);
    }

    /**
     * Un virement de jeton TRC-20 à signer (l'appel « transfer » du contrat, que
     * TronGrid prépare) ; null si le nœud refuse. `visible` faux : adresses en
     * hexadécimal, le format que les portefeuilles attendent par WalletConnect.
     */
    public static function preparerVirementJeton(string $de, string $vers, int $unites, string $contrat = self::USDT, bool $visible = true): ?array
    {
        $versHex = self::adresseEnHex($vers);
        if (! $versHex || $unites <= 0) {
            return null;
        }
        $corps = [
            'owner_address'     => $visible ? $de : self::adresseEnHex($de),
            'contract_address'  => $visible ? $contrat : self::adresseEnHex($contrat),
            'function_selector' => 'transfer(address,uint256)',
            'parameter'         => self::parametresTransfert($versHex, $unites),
            'fee_limit'         => self::USDT_FEE_LIMIT,
            'call_value'        => 0,
            'visible'           => $visible,
        ];
        $r = self::appel('/wallet/triggersmartcontract', $corps);
        $tx = $r['transaction'] ?? null;

        return isset($tx['txID'], $tx['raw_data_hex']) ? $tx : null;
    }

    /** Les paramètres ABI de transfer(address,uint256) : l'adresse (20 octets) puis le montant, 32 octets chacun. */
    public static function parametresTransfert(string $versHex41, int $unites): string
    {
        return str_pad(substr(strtolower($versHex41), 2), 64, '0', STR_PAD_LEFT).str_pad(dechex($unites), 64, '0', STR_PAD_LEFT);
    }

    public static function dernierRecu(string $adresse): ?array
    {
        try {
            $r = Http::timeout(12)->withHeaders(self::entetes())
                ->get(self::API.'/v1/accounts/'.$adresse.'/transactions', ['only_to' => 'true', 'only_confirmed' => 'true', 'limit' => 5])
                ->json('data') ?? [];
        } catch (\Throwable) {
            return null;
        }
        foreach ($r as $t) {
            $c = $t['raw_data']['contract'][0] ?? null;
            if (($c['type'] ?? '') === 'TransferContract' && ($t['ret'][0]['contractRet'] ?? '') === 'SUCCESS') {
                $v = $c['parameter']['value'];

                return [$t['txID'], (int) $v['amount'], self::adresseDepuisHex($v['owner_address'] ?? '')];
            }
        }

        return null;
    }

    /** Une transaction TRX à signer (TronGrid la prépare) ; null si le nœud refuse. */
    public static function preparerVirement(string $de, string $vers, int $sun, bool $visible = true): ?array
    {
        // `visible` faux : adresses en hexadécimal (41…), le format de TronWeb que
        // les portefeuilles attendent quand ils signent par WalletConnect.
        $corps = $visible
            ? ['owner_address' => $de, 'to_address' => $vers, 'amount' => $sun, 'visible' => true]
            : ['owner_address' => self::adresseEnHex($de), 'to_address' => self::adresseEnHex($vers), 'amount' => $sun, 'visible' => false];
        $r = self::appel('/wallet/createtransaction', $corps);

        return isset($r['txID'], $r['raw_data_hex']) ? $r : null;
    }

    /**
     * Repousse l'expiration d'une transaction préparée (le nœud la fixe à 60 s :
     * trop court quand le client passe par son portefeuille pour la valider).
     * On réécrit le champ 8 (expiration) de raw_data dans le protobuf, puis le
     * txID (= sha256 du protobuf). Le nœud accepte jusqu'à 24 h. En cas de doute
     * sur le format, la transaction est rendue telle quelle.
     */
    public static function prolonger(array $tx, int $secondes): array
    {
        $brut = @hex2bin((string) ($tx['raw_data_hex'] ?? ''));
        if ($brut === false || $brut === '') {
            return $tx;
        }
        $expiration = (int) floor(microtime(true) * 1000) + $secondes * 1000;
        $sortie = '';
        $fait = false;
        $n = strlen($brut);
        $i = 0;
        while ($i < $n) {
            $debut = $i;
            [$cle, $i] = self::lireVarint($brut, $i);
            $type = $cle & 7;
            if ($type === 0) {
                [, $i] = self::lireVarint($brut, $i);
            } elseif ($type === 2) {
                [$longueur, $i] = self::lireVarint($brut, $i);
                $i += $longueur;
            } elseif ($type === 1) {
                $i += 8;
            } elseif ($type === 5) {
                $i += 4;
            } else {
                return $tx;
            }
            if ($i > $n) {
                return $tx;
            }
            if ($cle === (8 << 3)) {
                $sortie .= self::ecrireVarint(8 << 3).self::ecrireVarint($expiration);
                $fait = true;
            } else {
                $sortie .= substr($brut, $debut, $i - $debut);
            }
        }
        if (! $fait) {
            return $tx;
        }
        $tx['raw_data']['expiration'] = $expiration;
        $tx['raw_data_hex'] = bin2hex($sortie);
        $tx['txID'] = hash('sha256', $sortie);

        return $tx;
    }

    private static function lireVarint(string $o, int $i): array
    {
        $valeur = 0;
        $decalage = 0;
        $n = strlen($o);
        do {
            if ($i >= $n || $decalage > 63) {
                return [0, $n + 1];
            }
            $octet = ord($o[$i++]);
            $valeur |= ($octet & 0x7F) << $decalage;
            $decalage += 7;
        } while ($octet & 0x80);

        return [$valeur, $i];
    }

    private static function ecrireVarint(int $v): string
    {
        $o = '';
        while ($v > 0x7F) {
            $o .= chr(($v & 0x7F) | 0x80);
            $v >>= 7;
        }

        return $o.chr($v);
    }

    /** « T… » → « 41… » (21 octets en hexadécimal) ; null si l'adresse est fausse. */
    public static function adresseEnHex(string $adresse): ?string
    {
        $o = self::base58decode($adresse);

        return $o !== null && strlen($o) === 25 ? bin2hex(substr($o, 0, 21)) : null;
    }

    /**
     * Diffuse une transaction DÉJÀ signée par le portefeuille du client
     * (WalletConnect) : [ok, code d'erreur, message].
     */
    public static function diffuserSignee(array $tx): array
    {
        return self::reponseDiffusion(self::appel('/wallet/broadcasttransaction', $tx));
    }

    /** Diffuse une transaction signée : [ok, code d'erreur, message]. */
    public static function diffuser(array $tx, string $signature): array
    {
        return self::reponseDiffusion(self::appel('/wallet/broadcasttransaction', $tx + ['signature' => [$signature]]));
    }

    private static function reponseDiffusion(?array $r): array
    {
        if ($r === null) {
            return [false, 'RESEAU', 'Le réseau TRON ne répond pas.'];
        }
        if (! empty($r['result'])) {
            return [true, null, null];
        }
        $message = isset($r['message']) && ctype_xdigit($r['message']) ? (string) hex2bin($r['message']) : (string) ($r['message'] ?? '');

        return [false, (string) ($r['code'] ?? 'INCONNU'), $message];
    }

    private static function appel(string $chemin, array $corps): ?array
    {
        try {
            $rep = Http::timeout(15)->withHeaders(self::entetes())->post(self::API.$chemin, $corps);

            return $rep->successful() ? ($rep->json() ?? []) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function entetes(): array
    {
        $cle = \App\Models\Setting::get('trongrid_api_key');
        // « TchinServeur/1.0 » est déclaré dans TronGrid (AllowList User Agent) :
        // la clé ne sert à personne d'autre.
        $entetes = ['User-Agent' => 'TchinServeur/1.0'];

        return $cle ? $entetes + ['TRON-PRO-API-KEY' => $cle] : $entetes;
    }

    private static function adresseDepuisHex(string $hex): ?string
    {
        return strlen($hex) === 42 && ctype_xdigit($hex) ? self::base58check(hex2bin($hex)) : null;
    }

    // ------------------------------------------------------------------ Base58

    public static function base58check(string $octets): string
    {
        return self::base58encode($octets.substr(hash('sha256', hash('sha256', $octets, true), true), 0, 4));
    }

    private const ALPHABET = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';

    private static function base58encode(string $octets): string
    {
        $chiffres = array_values(unpack('C*', $octets));
        $sortie = '';
        while ($chiffres) {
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

    private static function base58decode(string $texte): ?string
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

    // ------------------------------------------------------------------ Keccak-256

    private const RC = [
        [0x00000000, 0x00000001], [0x00000000, 0x00008082], [0x80000000, 0x0000808A], [0x80000000, 0x80008000],
        [0x00000000, 0x0000808B], [0x00000000, 0x80000001], [0x80000000, 0x80008081], [0x80000000, 0x00008009],
        [0x00000000, 0x0000008A], [0x00000000, 0x00000088], [0x00000000, 0x80008009], [0x00000000, 0x8000000A],
        [0x00000000, 0x8000808B], [0x80000000, 0x0000008B], [0x80000000, 0x00008089], [0x80000000, 0x00008003],
        [0x80000000, 0x00008002], [0x80000000, 0x00000080], [0x00000000, 0x0000800A], [0x80000000, 0x8000000A],
        [0x80000000, 0x80008081], [0x80000000, 0x00008080], [0x00000000, 0x80000001], [0x80000000, 0x80008008],
    ];

    /** Décalages de rotation, indice x + 5y. */
    private const ROT = [0, 1, 62, 28, 27, 36, 44, 6, 55, 20, 3, 10, 43, 25, 39, 41, 45, 15, 21, 8, 18, 2, 61, 56, 14];

    public static function keccak256(string $message): string
    {
        $taux = 136;
        // Bourrage Keccak d'origine : 0x01 … 0x80 (SHA3 met 0x06).
        $message .= "\x01";
        $message .= str_repeat("\x00", ($taux - strlen($message) % $taux) % $taux);
        $message[strlen($message) - 1] = chr(ord($message[strlen($message) - 1]) | 0x80);

        $etat = array_fill(0, 25, 0);
        foreach (str_split($message, $taux) as $bloc) {
            for ($i = 0; $i < 17; $i++) {
                $etat[$i] ^= unpack('P', substr($bloc, $i * 8, 8))[1];
            }
            $etat = self::keccakF($etat);
        }

        $sortie = '';
        for ($i = 0; $i < 4; $i++) {
            $sortie .= pack('P', $etat[$i]);
        }

        return $sortie;
    }

    private static function keccakF(array $a): array
    {
        $rc = array_map(fn ($p) => ($p[0] << 32) | $p[1], self::RC);
        for ($tour = 0; $tour < 24; $tour++) {
            // θ
            $c = [];
            for ($x = 0; $x < 5; $x++) {
                $c[$x] = $a[$x] ^ $a[$x + 5] ^ $a[$x + 10] ^ $a[$x + 15] ^ $a[$x + 20];
            }
            for ($x = 0; $x < 5; $x++) {
                $d = $c[($x + 4) % 5] ^ self::rotl($c[($x + 1) % 5], 1);
                for ($y = 0; $y < 25; $y += 5) {
                    $a[$x + $y] ^= $d;
                }
            }
            // ρ et π : B[y, 2x+3y] = rot(A[x, y])
            $b = array_fill(0, 25, 0);
            for ($x = 0; $x < 5; $x++) {
                for ($y = 0; $y < 5; $y++) {
                    $b[$y + 5 * ((2 * $x + 3 * $y) % 5)] = self::rotl($a[$x + 5 * $y], self::ROT[$x + 5 * $y]);
                }
            }
            // χ
            for ($y = 0; $y < 25; $y += 5) {
                for ($x = 0; $x < 5; $x++) {
                    $a[$x + $y] = $b[$x + $y] ^ ((~$b[($x + 1) % 5 + $y]) & $b[($x + 2) % 5 + $y]);
                }
            }
            // ι
            $a[0] ^= $rc[$tour];
        }

        return $a;
    }

    private static function rotl(int $x, int $n): int
    {
        if ($n === 0) {
            return $x;
        }
        $masque = $n === 63 ? PHP_INT_MAX : (1 << $n) - 1;

        return ($x << $n) | (($x >> (64 - $n)) & $masque);
    }

    /** Complète à gauche avec des zéros jusqu'à 32 octets. */
    private static function gauche(string $octets): string
    {
        return str_pad($octets, 32, "\x00", STR_PAD_LEFT);
    }
}
