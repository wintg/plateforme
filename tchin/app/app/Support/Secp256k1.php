<?php

namespace App\Support;

/**
 * La courbe secp256k1, en bcmath (29 sept. 2026), pour BNB Chain.
 *
 * OpenSSL signe un message qu'il hache lui-même (SHA-256) : c'est ce qu'il faut à
 * TRON (App\Support\Tron). BNB Chain, comme Ethereum, signe le Keccak-256 de la
 * transaction et veut l'identifiant de récupération (v). D'où ce calcul fait main :
 *  - signature ECDSA déterministe (RFC 6979, HMAC-SHA256) ;
 *  - s « bas » (EIP-2) : s > n/2 est remplacé par n − s ;
 *  - récupération de la clé publique d'une signature : chaque signature est
 *    vérifiée avant d'être envoyée.
 * Coordonnées jacobiennes (pas d'inverse à chaque pas). Vérifié contre l'exemple
 * de l'EIP-155 (clé 0x46…46 : r, s et v identiques à la norme).
 */
final class Secp256k1
{
    public const P = '115792089237316195423570985008687907853269984665640564039457584007908834671663';

    public const N = '115792089237316195423570985008687907852837564279074904382605163141518161494337';

    public const GX = '55066263022277343669578718895168534326250603453777594175500187360389116729240';

    public const GY = '32670510020758816978083085130507043184471273380659243275938904335757337482424';

    // ------------------------------------------------------------------ Nombres

    /** Hexadécimal → décimal (bcmath). */
    public static function dec(string $hex): string
    {
        $hex = ltrim(strtolower($hex), '0');
        $d = '0';
        foreach (str_split(str_pad($hex, (int) ceil(max(strlen($hex), 1) / 7) * 7, '0', STR_PAD_LEFT), 7) as $bloc) {
            $d = bcadd(bcmul($d, '268435456'), (string) hexdec($bloc));
        }

        return $d;
    }

    /** Décimal → hexadécimal sur `octets` octets (0 = le plus court, sans zéro devant). */
    public static function hex(string $dec, int $octets = 32): string
    {
        $h = '';
        while (bccomp($dec, '0') > 0) {
            $h = str_pad(dechex((int) bcmod($dec, '268435456')), 7, '0', STR_PAD_LEFT).$h;
            $dec = bcdiv($dec, '268435456', 0);
        }
        $h = ltrim($h, '0');

        return $octets > 0 ? str_pad($h, $octets * 2, '0', STR_PAD_LEFT) : $h;
    }

    private static function mod(string $a, string $m): string
    {
        $r = bcmod($a, $m);

        return bccomp($r, '0') < 0 ? bcadd($r, $m) : $r;
    }

    private static function inv(string $a, string $m): string
    {
        return bcpowmod(self::mod($a, $m), bcsub($m, '2'), $m);
    }

    // ------------------------------------------------------------------ Points (jacobiens)

    private static function doubler(array $p): array
    {
        [$x, $y, $z] = $p;
        if ($z === '0' || $y === '0') {
            return ['0', '1', '0'];
        }
        $P = self::P;
        $yy = self::mod(bcmul($y, $y), $P);
        $s = self::mod(bcmul('4', bcmul($x, $yy)), $P);
        $m = self::mod(bcmul('3', bcmul($x, $x)), $P);
        $x3 = self::mod(bcsub(bcmul($m, $m), bcmul('2', $s)), $P);
        $y3 = self::mod(bcsub(bcmul($m, bcsub($s, $x3)), bcmul('8', bcmul($yy, $yy))), $P);
        $z3 = self::mod(bcmul('2', bcmul($y, $z)), $P);

        return [$x3, $y3, $z3];
    }

    private static function ajouter(array $p, array $q): array
    {
        if ($p[2] === '0') {
            return $q;
        }
        if ($q[2] === '0') {
            return $p;
        }
        $P = self::P;
        $z1z1 = self::mod(bcmul($p[2], $p[2]), $P);
        $z2z2 = self::mod(bcmul($q[2], $q[2]), $P);
        $u1 = self::mod(bcmul($p[0], $z2z2), $P);
        $u2 = self::mod(bcmul($q[0], $z1z1), $P);
        $s1 = self::mod(bcmul($p[1], bcmul($q[2], $z2z2)), $P);
        $s2 = self::mod(bcmul($q[1], bcmul($p[2], $z1z1)), $P);
        if ($u1 === $u2) {
            return $s1 === $s2 ? self::doubler($p) : ['0', '1', '0'];
        }
        $h = self::mod(bcsub($u2, $u1), $P);
        $r = self::mod(bcsub($s2, $s1), $P);
        $hh = self::mod(bcmul($h, $h), $P);
        $hhh = self::mod(bcmul($h, $hh), $P);
        $v = self::mod(bcmul($u1, $hh), $P);
        $x3 = self::mod(bcsub(bcsub(bcmul($r, $r), $hhh), bcmul('2', $v)), $P);
        $y3 = self::mod(bcsub(bcmul($r, bcsub($v, $x3)), bcmul($s1, $hhh)), $P);
        $z3 = self::mod(bcmul($h, bcmul($p[2], $q[2])), $P);

        return [$x3, $y3, $z3];
    }

    private static function multiplier(string $k, array $point): array
    {
        $r = ['0', '1', '0'];
        foreach (str_split(self::binaire($k)) as $bit) {
            $r = self::doubler($r);
            if ($bit === '1') {
                $r = self::ajouter($r, $point);
            }
        }

        return $r;
    }

    private static function binaire(string $dec): string
    {
        $b = '';
        foreach (str_split(self::hex($dec, 0) ?: '0') as $c) {
            $b .= str_pad(decbin(hexdec($c)), 4, '0', STR_PAD_LEFT);
        }

        return ltrim($b, '0') ?: '0';
    }

    /** Jacobien → affine [x, y] ; null à l'infini. */
    private static function affine(array $p): ?array
    {
        if ($p[2] === '0') {
            return null;
        }
        $zi = self::inv($p[2], self::P);
        $zi2 = self::mod(bcmul($zi, $zi), self::P);

        return [self::mod(bcmul($p[0], $zi2), self::P), self::mod(bcmul($p[1], bcmul($zi2, $zi)), self::P)];
    }

    private static function g(): array
    {
        return [self::GX, self::GY, '1'];
    }

    // ------------------------------------------------------------------ Clés, signature

    /** La clé publique (x‖y, 64 octets bruts) d'une clé privée (32 octets bruts). */
    public static function publique(string $d32): string
    {
        [$x, $y] = self::affine(self::multiplier(self::dec(bin2hex($d32)), self::g()));

        return hex2bin(self::hex($x).self::hex($y));
    }

    /**
     * Signe un condensé de 32 octets : [r, s, recid] (r, s en hexadécimal 64
     * caractères ; recid 0 ou 1), déterministe (RFC 6979), s bas.
     */
    public static function signer(string $hash32, string $d32): array
    {
        $n = self::N;
        $d = self::dec(bin2hex($d32));
        $z = self::mod(self::dec(bin2hex($hash32)), $n);
        $x = str_pad(hex2bin(self::hex($d)), 32, "\0", STR_PAD_LEFT);
        $h1 = hex2bin(self::hex($z));
        $v = str_repeat("\x01", 32);
        $k = str_repeat("\x00", 32);
        $k = hash_hmac('sha256', $v."\x00".$x.$h1, $k, true);
        $v = hash_hmac('sha256', $v, $k, true);
        $k = hash_hmac('sha256', $v."\x01".$x.$h1, $k, true);
        $v = hash_hmac('sha256', $v, $k, true);
        for ($essai = 0; $essai < 20; $essai++) {
            $v = hash_hmac('sha256', $v, $k, true);
            $kk = self::dec(bin2hex($v));
            if (bccomp($kk, '1') >= 0 && bccomp($kk, $n) < 0) {
                $R = self::affine(self::multiplier($kk, self::g()));
                $r = self::mod($R[0], $n);
                if ($r !== '0') {
                    $s = self::mod(bcmul(self::inv($kk, $n), bcadd($z, bcmul($r, $d))), $n);
                    if ($s !== '0') {
                        $recid = (int) bcmod($R[1], '2') | (bccomp($R[0], $n) >= 0 ? 2 : 0);
                        if (bccomp($s, bcdiv($n, '2', 0)) > 0) {
                            $s = bcsub($n, $s);
                            $recid ^= 1;
                        }

                        return [self::hex($r), self::hex($s), $recid];
                    }
                }
            }
            $k = hash_hmac('sha256', $v."\x00", $k, true);
            $v = hash_hmac('sha256', $v, $k, true);
        }
        throw new \RuntimeException('Signature impossible.');
    }

    /** La clé publique (x‖y, 64 octets) qui a produit cette signature ; null si elle est invalide. */
    public static function recuperer(string $hash32, string $rHex, string $sHex, int $recid): ?string
    {
        $n = self::N;
        $P = self::P;
        $r = self::dec($rHex);
        $s = self::dec($sHex);
        if (bccomp($r, '1') < 0 || bccomp($r, $n) >= 0 || bccomp($s, '1') < 0 || bccomp($s, $n) >= 0) {
            return null;
        }
        $x = ($recid & 2) ? bcadd($r, $n) : $r;
        if (bccomp($x, $P) >= 0) {
            return null;
        }
        $alpha = self::mod(bcadd(bcpowmod($x, '3', $P), '7'), $P);
        $beta = bcpowmod($alpha, bcdiv(bcadd($P, '1'), '4', 0), $P);
        if (self::mod(bcmul($beta, $beta), $P) !== $alpha) {
            return null;
        }
        $y = ((int) bcmod($beta, '2') === ($recid & 1)) ? $beta : bcsub($P, $beta);
        $e = self::mod(self::dec(bin2hex($hash32)), $n);
        $ri = self::inv($r, $n);
        $u1 = self::mod(bcmul(bcsub('0', $e), $ri), $n);
        $u2 = self::mod(bcmul($s, $ri), $n);
        $q = self::affine(self::ajouter(self::multiplier($u1, self::g()), self::multiplier($u2, [$x, $y, '1'])));

        return $q ? hex2bin(self::hex($q[0]).self::hex($q[1])) : null;
    }
}
