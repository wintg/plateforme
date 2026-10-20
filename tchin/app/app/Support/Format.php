<?php

namespace App\Support;

class Format
{
    /** Formate un montant FCFA en version courte : 100000 -> 100k, 1500000 -> 1,5M. */
    public static function short($n): string
    {
        $n = (int) $n;
        if ($n < 1000) {
            return (string) $n;
        }

        $fmt = fn ($v) => rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',');

        if ($n < 1_000_000) {
            return $fmt($n / 1000).'k';
        }
        if ($n < 1_000_000_000) {
            return $fmt($n / 1_000_000).'M';
        }

        return $fmt($n / 1_000_000_000).'Md';
    }
}
