<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Le réseau TON, fait main (17 oct. 2026) : cellules et BOC, adresses, clés tirées de la phrase
 * de récupération, et virements signés depuis le portefeuille principal de Tchin (GRAM).
 *
 *  - Deux versions de portefeuille : v4R2 et W5 (v5R1), leur code officiel lu sur le réseau
 *    (empreintes vérifiées : feb5ff68… et 20834b7b…), rangé ci-dessous.
 *  - La phrase : format TON (24 mots, « TON default seed ») ou BIP39 (12 ou 24 mots, chemin
 *    m/44'/607'/0', celui de Keeper, Ledger, Trust). La bonne combinaison est celle dont
 *    l'adresse est EXACTEMENT celle du principal : self::trouverCle.
 *  - Envoi par toncenter (sendBoc) ; tant que le portefeuille n'est pas activé, le premier
 *    virement l'active (StateInit joint).
 */
class Ton
{
    public const API2 = 'https://toncenter.com/api/v2';
    public const API3 = 'https://toncenter.com/api/v3';

    /** Le code officiel des portefeuilles (BOC, base64), lu sur le réseau le 17 oct. 2026. */
    public const CODES = [
        'v4r2' => 'te6ccgECFAEAAtQAART/APSkE/S88sgLAQIBIAIDAgFIBAUE+PKDCNcYINMf0x/THwL4I7vyZO1E0NMf0x/T//QE0VFDuvKhUVG68qIF+QFUEGT5EPKj+AAkpMjLH1JAyx9SMMv/UhD0AMntVPgPAdMHIcAAn2xRkyDXSpbTB9QC+wDoMOAhwAHjACHAAuMAAcADkTDjDQOkyMsfEssfy/8QERITAubQAdDTAyFxsJJfBOAi10nBIJJfBOAC0x8hghBwbHVnvSKCEGRzdHK9sJJfBeAD+kAwIPpEAcjKB8v/ydDtRNCBAUDXIfQEMFyBAQj0Cm+hMbOSXwfgBdM/yCWCEHBsdWe6kjgw4w0DghBkc3RyupJfBuMNBgcCASAICQB4AfoA9AQw+CdvIjBQCqEhvvLgUIIQcGx1Z4MesXCAGFAEywUmzxZY+gIZ9ADLaRfLH1Jgyz8gyYBA+wAGAIpQBIEBCPRZMO1E0IEBQNcgyAHPFvQAye1UAXKwjiOCEGRzdHKDHrFwgBhQBcsFUAPPFiP6AhPLassfyz/JgED7AJJfA+ICASAKCwBZvSQrb2omhAgKBrkPoCGEcNQICEekk30pkQzmkD6f+YN4EoAbeBAUiYcVnzGEAgFYDA0AEbjJftRNDXCx+AA9sp37UTQgQFA1yH0BDACyMoHy//J0AGBAQj0Cm+hMYAIBIA4PABmtznaiaEAga5Drhf/AABmvHfaiaEAQa5DrhY/AAG7SB/oA1NQi+QAFyMoHFcv/ydB3dIAYyMsFywIizxZQBfoCFMtrEszMyXP7AMhAFIEBCPRR8qcCAHCBAQjXGPoA0z/IVCBHgQEI9FHyp4IQbm90ZXB0gBjIywXLAlAGzxZQBPoCFMtqEssfyz/Jc/sAAgBsgQEI1xj6ANM/MFIkgQEI9Fnyp4IQZHN0cnB0gBjIywXLAlAFzxZQA/oCE8tqyx8Syz/Jc/sAAAr0AMntVA==',
        'v5r1' => 'te6ccgECFAEAAoEAART/APSkE/S88sgLAQIBIAIDAgFIBAUBAvIOAtzQINdJwSCRW49jINcLHyCCEGV4dG69IYIQc2ludL2wkl8D4IIQZXh0brqOtIAg1yEB0HTXIfpAMPpE+Cj6RDBYvZFb4O1E0IEBQdch9AWDB/QOb6ExkTDhgEDXIXB/2zzgMSDXSYECgLmRMOBw4hAPAgEgBgcCASAICQAZvl8PaiaECAoOuQ+gLAIBbgoLAgFIDA0AGa3OdqJoQCDrkOuF/8AAGa8d9qJoQBDrkOuFj8AAF7Ml+1E0HHXIdcLH4AARsmL7UTQ1woAgAR4g1wsfghBzaWduuvLgin8PAeaO8O2i7fshgwjXIgKDCNcjIIAg1yHTH9Mf0x/tRNDSANMfINMf0//XCgAK+QFAzPkQmiiUXwrbMeHywIffArNQB7Dy0IRRJbry4IVQNrry4Ib4I7vy0IgikvgA3gGkf8jKAMsfAc8Wye1UIJL4D95w2zzYEAP27aLt+wL0BCFukmwhjkwCIdc5MHCUIccAs44tAdcoIHYeQ2wg10nACPLgkyDXSsAC8uCTINcdBscSwgBSMLDy0InXTNc5MAGk6GwShAe78uCT10rAAPLgk+1V4tIAAcAAkVvg69csCBQgkXCWAdcsCBwS4lIQseMPINdKERITAJYB+kAB+kT4KPpEMFi68uCR7UTQgQFB1xj0BQSdf8jKAEAEgwf0U/Lgi44UA4MH9Fvy4Iwi1woAIW4Bs7Dy0JDiyFADzxYS9ADJ7VQAcjDXLAgkji0h8uCS0gDtRNDSAFETuvLQj1RQMJExnAGBAUDXIdcKAPLgjuLIygBYzxbJ7VST8sCN4gAQk1vbMeHXTNA=',
    ];

    /** La version du portefeuille (sous-portefeuille v4R2 standard ; wallet_id W5 du réseau principal, chaîne 0). */
    public const V4_SOUS = 698983191;
    public const V5_ID = 2147483409;

    // ================================================================ Cellules

    /** Une cellule : ses bits (chaîne de « 0 »/« 1 », au plus 1023) et ses références (au plus 4). */
    public static function cellule(string $bits = '', array $refs = []): array
    {
        return ['b' => $bits, 'r' => $refs];
    }

    public static function uint(int|string $n, int $taille): string
    {
        $n = (string) $n;
        $s = '';
        for ($i = 0; $i < $taille; $i++) {
            $s = (bcmod($n, '2') === '0' ? '0' : '1').$s;
            $n = bcdiv($n, '2', 0);
        }
        if ($n !== '0') {
            throw new \InvalidArgumentException('Nombre trop grand pour '.$taille.' bits');
        }

        return $s;
    }

    public static function int(int $n, int $taille): string
    {
        return self::uint($n < 0 ? bcadd(bcpow('2', (string) $taille), (string) $n) : (string) $n, $taille);
    }

    public static function octets(string $o): string
    {
        $s = '';
        foreach (str_split(bin2hex($o), 2) as $h) {
            if ($h !== '') {
                $s .= str_pad(base_convert($h, 16, 2), 8, '0', STR_PAD_LEFT);
            }
        }

        return $s;
    }

    /** Un montant (Grams$_ : VarUInteger 16) : la longueur en octets sur 4 bits, puis le nombre. */
    public static function montant(string $nano): string
    {
        if ($nano === '0') {
            return '0000';
        }
        $hex = self::bcHex($nano);
        $l = intdiv(strlen($hex) + 1, 2);

        return self::uint($l, 4).self::uint($nano, $l * 8);
    }

    /** MsgAddressInt standard : 10, pas d'anycast, la chaîne (8 bits), l'empreinte (256 bits). */
    public static function adresseBits(array $a): string
    {
        return '100'.self::int($a['chaine'], 8).self::octets($a['hash']);
    }

    /** L'empreinte (« representation hash ») d'une cellule ordinaire, et sa profondeur. */
    public static function empreinte(array $c): string
    {
        return self::hd($c)[0];
    }

    private static function hd(array $c): array
    {
        $bits = $c['b'];
        $n = strlen($bits);
        $d1 = chr(count($c['r']));
        $d2 = chr(intdiv($n, 8) + intdiv($n + 7, 8));
        $donnees = $bits;
        if ($n % 8) {
            $donnees .= '1'.str_repeat('0', 7 - $n % 8);
        }
        $profondeur = 0;
        $prof = '';
        $emp = '';
        foreach ($c['r'] as $r) {
            [$h, $d] = self::hd($r);
            $profondeur = max($profondeur, $d + 1);
            $prof .= pack('n', $d);
            $emp .= $h;
        }

        return [hash('sha256', $d1.$d2.self::versOctets($donnees).$prof.$emp, true), $profondeur];
    }

    private static function versOctets(string $bits): string
    {
        $o = '';
        foreach (str_split($bits, 8) as $b) {
            if ($b !== '') {
                $o .= chr(bindec(str_pad($b, 8, '0')));
            }
        }

        return $o;
    }

    // ================================================================ BOC

    /** Lire un BOC (une racine) : la cellule. */
    public static function lireBoc(string $boc): array
    {
        $p = 0;
        $lire = function (int $n) use ($boc, &$p) {
            $s = substr($boc, $p, $n);
            $p += $n;

            return $s;
        };
        $nb = function (string $s) {
            return $s === '' ? 0 : (int) hexdec(bin2hex($s));
        };
        if (bin2hex($lire(4)) !== 'b5ee9c72') {
            throw new \RuntimeException('BOC inconnu');
        }
        $f = ord($lire(1));
        $avecIndex = (bool) ($f & 0x80);
        $tailleRef = $f & 7;
        $tailleOff = ord($lire(1));
        $cellules = $nb($lire($tailleRef));
        $racines = $nb($lire($tailleRef));
        $lire($tailleRef); // absentes
        $lire($tailleOff); // taille totale
        $racine = $nb($lire($tailleRef));
        if ($avecIndex) {
            $lire($tailleOff * $cellules);
        }
        $brutes = [];
        for ($i = 0; $i < $cellules; $i++) {
            $d1 = ord($lire(1));
            $d2 = ord($lire(1));
            $nRefs = $d1 & 7;
            $lon = intdiv($d2 + 1, 2);
            $donnees = self::octets($lire($lon));
            if ($d2 % 2) { // dernier octet incomplet : on retire la balise de fin
                $donnees = rtrim($donnees, '0');
                $donnees = substr($donnees, 0, -1);
            }
            $refs = [];
            for ($k = 0; $k < $nRefs; $k++) {
                $refs[] = $nb($lire($tailleRef));
            }
            $brutes[$i] = ['b' => $donnees, 'ri' => $refs];
        }
        $faites = [];
        $construire = function (int $i) use (&$construire, &$brutes, &$faites) {
            if (isset($faites[$i])) {
                return $faites[$i];
            }
            $c = ['b' => $brutes[$i]['b'], 'r' => array_map(fn ($j) => $construire($j), $brutes[$i]['ri'])];

            return $faites[$i] = $c;
        };

        return $construire($racine);
    }

    /** Écrire un BOC (une racine, avec contrôle CRC32C). */
    public static function ecrireBoc(array $racine): string
    {
        // Les cellules, sans doublon, dans un ordre où chaque cellule vient AVANT toutes celles
        // qu'elle référence (tri topologique : ordre postfixe inversé ; une cellule partagée
        // par plusieurs parents vient après eux tous).
        $vues = [];
        $post = [];
        $visiter = function (array $c) use (&$visiter, &$vues, &$post) {
            $h = bin2hex(self::empreinte($c));
            if (isset($vues[$h])) {
                return;
            }
            $vues[$h] = true;
            foreach ($c['r'] as $r) {
                $visiter($r);
            }
            $post[] = $c;
        };
        $visiter($racine);
        $liste = array_reverse($post);
        $index = [];
        foreach ($liste as $i => $c) {
            $index[bin2hex(self::empreinte($c))] = $i;
        }
        $n = count($liste);
        $tailleRef = max(1, intdiv(strlen(self::bcHex((string) $n)) + 1, 2));
        $corps = '';
        foreach ($liste as $c) {
            $bits = $c['b'];
            $l = strlen($bits);
            $corps .= chr(count($c['r'])).chr(intdiv($l, 8) + intdiv($l + 7, 8));
            $d = $bits;
            if ($l % 8) {
                $d .= '1'.str_repeat('0', 7 - $l % 8);
            }
            $corps .= self::versOctets($d);
            foreach ($c['r'] as $r) {
                $corps .= self::entier($index[bin2hex(self::empreinte($r))], $tailleRef);
            }
        }
        $tailleOff = max(1, intdiv(strlen(dechex(strlen($corps))) + 1, 2));
        $boc = hex2bin('b5ee9c72').chr(0x40 | $tailleRef).chr($tailleOff)
            .self::entier($n, $tailleRef).self::entier(1, $tailleRef).self::entier(0, $tailleRef)
            .self::entier(strlen($corps), $tailleOff).self::entier(0, $tailleRef).$corps;

        return $boc.pack('V', hexdec(hash('crc32c', $boc)));
    }

    private static function entier(int $n, int $taille): string
    {
        return substr(pack('J', $n), 8 - $taille);
    }

    private static function bcHex(string $n): string
    {
        $h = '';
        do {
            $h = dechex((int) bcmod($n, '16')).$h;
            $n = bcdiv($n, '16', 0);
        } while ($n !== '0');

        return $h;
    }

    // ================================================================ Adresses

    /** Lire une adresse (« EQ… », « UQ… » ou « 0:hex ») : chaîne, empreinte, rebond. */
    public static function adresse(string $a): ?array
    {
        $a = trim($a);
        if (preg_match('/^(-?[01]):([0-9a-fA-F]{64})$/', $a, $m)) {
            return ['chaine' => (int) $m[1], 'hash' => hex2bin($m[2]), 'rebond' => true];
        }
        $o = base64_decode(strtr($a, '-_', '+/'), true);
        if ($o === false || strlen($o) !== 36) {
            return null;
        }
        if (pack('n', self::crc16(substr($o, 0, 34))) !== substr($o, 34)) {
            return null;
        }
        $f = ord($o[0]) & 0x7F; // sans le drapeau « testnet »
        if (! in_array($f, [0x11, 0x51], true)) {
            return null;
        }
        $chaine = ord($o[1]) > 127 ? ord($o[1]) - 256 : ord($o[1]);

        return ['chaine' => $chaine, 'hash' => substr($o, 2, 32), 'rebond' => $f === 0x11];
    }

    /** L'adresse lisible : « UQ… » (sans rebond) ou « EQ… ». */
    public static function lisible(int $chaine, string $hash, bool $rebond = false): string
    {
        $o = chr($rebond ? 0x11 : 0x51).chr($chaine & 0xFF).$hash;

        return strtr(base64_encode($o.pack('n', self::crc16($o))), '+/', '-_');
    }

    public static function memeAdresse(string $a, string $b): bool
    {
        $x = self::adresse($a);
        $y = self::adresse($b);

        return $x && $y && $x['chaine'] === $y['chaine'] && hash_equals($x['hash'], $y['hash']);
    }

    private static function crc16(string $d): int
    {
        $crc = 0;
        for ($i = 0, $n = strlen($d); $i < $n; $i++) {
            $crc ^= ord($d[$i]) << 8;
            for ($k = 0; $k < 8; $k++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return $crc;
    }

    // ================================================================ Clés et portefeuilles

    /** Les clés possibles d'une phrase : format TON, puis BIP39 (m/44'/607'/0'). Chaque : [nom, graine 32 octets]. */
    public static function clesPossibles(string $phrase): array
    {
        $mots = implode(' ', preg_split('/\s+/', strtolower(trim($phrase))));
        $cles = [];
        $entropie = hash_hmac('sha512', '', $mots, true);
        $cles[] = ['ton', substr(hash_pbkdf2('sha512', $entropie, 'TON default seed', 100000, 64, true), 0, 32)];
        $graine = hash_pbkdf2('sha512', $mots, 'mnemonic', 2048, 64, true);
        $i = hash_hmac('sha512', $graine, 'ed25519 seed', true);
        [$k, $c] = [substr($i, 0, 32), substr($i, 32)];
        foreach ([44, 607, 0] as $n) {
            $i = hash_hmac('sha512', "\0".$k.pack('N', $n | 0x80000000), $c, true);
            [$k, $c] = [substr($i, 0, 32), substr($i, 32)];
        }
        $cles[] = ['bip39', $k];

        return $cles;
    }

    /** Les données de départ d'un portefeuille (numéro 0) pour une clé publique. */
    public static function donnees(string $version, string $publique): array
    {
        return $version === 'v4r2'
            ? self::cellule(self::uint(0, 32).self::uint(self::V4_SOUS, 32).self::octets($publique).'0')
            : self::cellule('1'.self::uint(0, 32).self::uint(self::V5_ID, 32).self::octets($publique).'0');
    }

    /** Le StateInit d'un portefeuille : pas de split_depth ni special, le code, les données, pas de library. */
    public static function stateInit(string $version, string $publique): array
    {
        return self::cellule('00110', [self::lireBoc(base64_decode(self::CODES[$version])), self::donnees($version, $publique)]);
    }

    /** L'adresse (chaîne 0) d'un portefeuille pour une clé publique. */
    public static function adresseDe(string $version, string $publique): string
    {
        return self::lisible(0, self::empreinte(self::stateInit($version, $publique)));
    }

    /**
     * La combinaison phrase → clé → version qui donne EXACTEMENT l'adresse du principal ;
     * null sinon (la phrase n'est pas celle de ce portefeuille).
     *
     * @return array{version: string, methode: string, graine: string, publique: string}|null
     */
    public static function trouverCle(string $phrase, string $principal): ?array
    {
        foreach (self::clesPossibles($phrase) as [$methode, $graine]) {
            $publique = substr(sodium_crypto_sign_seed_keypair($graine), 32, 32);
            foreach (['v5r1', 'v4r2'] as $version) {
                if (self::memeAdresse(self::adresseDe($version, $publique), $principal)) {
                    return ['version' => $version, 'methode' => $methode, 'graine' => $graine, 'publique' => $publique];
                }
            }
        }

        return null;
    }

    // ================================================================ Virements

    /** Le message interne vers le destinataire : montant, rebond selon l'adresse, commentaire facultatif. */
    public static function messageInterne(string $vers, string $nano, ?string $commentaire): array
    {
        $a = self::adresse($vers);
        $bits = '0'.'1'.($a['rebond'] ? '1' : '0').'0'.'00'.self::adresseBits($a).self::montant($nano)
            .'0'.self::montant('0').self::montant('0').self::uint(0, 64).self::uint(0, 32).'0';
        if ($commentaire !== null && $commentaire !== '') {
            return self::cellule($bits.'1', [self::cellule(self::uint(0, 32).self::octets(mb_strcut($commentaire, 0, 120, 'UTF-8')))]);
        }

        return self::cellule($bits.'0');
    }

    /**
     * Le message externe signé (BOC base64) : un virement depuis le portefeuille. $actif = false
     * (jamais activé) : le StateInit est joint, et le premier virement l'active.
     */
    public static function virement(array $cle, int $seqno, bool $actif, string $vers, string $nano, ?string $commentaire, int $validite = 120): string
    {
        $paire = sodium_crypto_sign_seed_keypair($cle['graine']);
        $secrete = sodium_crypto_sign_secretkey($paire);
        $interne = self::messageInterne($vers, $nano, $commentaire);
        $jusqua = time() + $validite;
        $mode = 3; // payer les frais à part, ignorer les erreurs d'action

        if ($cle['version'] === 'v4r2') {
            $contenu = self::cellule(self::uint(self::V4_SOUS, 32).self::uint($jusqua, 32).self::uint($seqno, 32).self::uint(0, 8).self::uint($mode, 8), [$interne]);
            $signature = sodium_crypto_sign_detached(self::empreinte($contenu), $secrete);
            $corps = self::cellule(self::octets($signature).$contenu['b'], $contenu['r']);
        } else {
            // W5 : la liste des actions (action_send_msg#0ec3c86d), puis la demande signée, signature à la fin.
            $actions = self::cellule(self::uint(0x0ec3c86d, 32).self::uint($mode, 8), [self::cellule(), $interne]);
            $contenu = self::cellule(self::uint(0x7369676e, 32).self::uint(self::V5_ID, 32).self::uint($jusqua, 32).self::uint($seqno, 32).'1'.'0', [$actions]);
            $signature = sodium_crypto_sign_detached(self::empreinte($contenu), $secrete);
            $corps = self::cellule($contenu['b'].self::octets($signature), $contenu['r']);
        }

        $moi = self::adresse(self::adresseDe($cle['version'], $cle['publique']));
        $bits = '10'.'00'.self::adresseBits($moi).self::montant('0');
        $refs = [];
        if (! $actif) {
            $bits .= '1'.'1';
            $refs[] = self::stateInit($cle['version'], $cle['publique']);
        } else {
            $bits .= '0';
        }
        $bits .= '1';
        $refs[] = $corps;

        return base64_encode(self::ecrireBoc(self::cellule($bits, $refs)));
    }

    // ================================================================ Le réseau

    /** L'état du portefeuille : actif ou non, numéro de séquence, solde (nano). Null si le réseau ne répond pas. */
    public static function etat(string $adresse): ?array
    {
        try {
            $r = self::http()->get(self::API3.'/walletInformation', ['address' => $adresse, 'use_v2' => 'false']);
            if (! $r->ok()) {
                return null;
            }
            $j = $r->json();

            return ['actif' => ($j['status'] ?? '') === 'active', 'seqno' => (int) ($j['seqno'] ?? 0), 'solde' => (string) ($j['balance'] ?? '0'), 'type' => $j['wallet_type'] ?? null];
        } catch (\Throwable $e) {
            Log::warning('TON état : '.$e->getMessage());

            return null;
        }
    }

    /** Envoyer un message signé ; rend null si accepté, sinon la raison. */
    public static function envoyer(string $boc): ?string
    {
        try {
            $r = self::http()->post(self::API2.'/sendBoc', ['boc' => $boc]);
            $j = $r->json();

            return ($j['ok'] ?? false) ? null : (string) ($j['error'] ?? ('HTTP '.$r->status()));
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }

    /** Faire tourner le message sans l'envoyer (frais, signature, format) : rend [ok, détail]. */
    public static function essayer(string $adresse, string $boc): array
    {
        try {
            $racine = self::lireBoc(base64_decode($boc));
            $corps = end($racine['r']);
            $init = count($racine['r']) > 1 ? $racine['r'][0] : null;
            $r = self::http()->post(self::API2.'/estimateFee', [
                'address'       => $adresse,
                'body'          => base64_encode(self::ecrireBoc($corps)),
                'init_code'     => $init ? base64_encode(self::ecrireBoc($init['r'][0])) : '',
                'init_data'     => $init ? base64_encode(self::ecrireBoc($init['r'][1])) : '',
                'ignore_chksig' => false,
            ]);

            return [(bool) ($r->json()['ok'] ?? false), $r->json()];
        } catch (\Throwable $e) {
            return [false, $e->getMessage()];
        }
    }

    private static function http()
    {
        $cle = (string) \App\Models\Setting::get('toncenter_api_key', '');

        return Http::timeout(15)->acceptJson()->withHeaders($cle !== '' ? ['X-API-Key' => $cle] : []);
    }
}
