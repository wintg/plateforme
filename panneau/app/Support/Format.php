<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Affichage commun des pages : tailles, durées, dates, nombres (en français, comme partout dans le panneau). */
class Format
{
    /** 16 384 000 000 -> « 15,3 Go » */
    public static function octets(int|float|null $n): string
    {
        if ($n === null) {
            return '-';
        }
        $unites = ['o', 'Ko', 'Mo', 'Go', 'To'];
        $i = 0;
        while (abs($n) >= 1024 && $i < count($unites) - 1) {
            $n /= 1024;
            $i++;
        }

        return number_format($n, $i === 0 || $n >= 100 || floor($n) == $n ? 0 : 1, ',', ' ').' '.$unites[$i];
    }

    /** 273 600 -> « 3 j 4 h » ; 5 400 -> « 1 h 30 min » */
    public static function duree(?int $secondes): string
    {
        if ($secondes === null) {
            return '-';
        }
        $j = intdiv($secondes, 86400);
        $h = intdiv($secondes % 86400, 3600);
        $m = intdiv($secondes % 3600, 60);

        return $j > 0 ? $j.' j '.$h.' h' : ($h > 0 ? $h.' h '.$m.' min' : max(1, $m).' min');
    }

    /** 12345 -> « 12 345 » */
    public static function nombre(int|float|null $n, int $decimales = 0): string
    {
        return $n === null ? '-' : number_format($n, $decimales, ',', ' ');
    }

    /** Une date ISO -> « 12 nov. 2026 à 14:05 » (ou « il y a 3 min » avec $relatif) */
    public static function date(?string $iso, bool $relatif = false): string
    {
        if (! $iso) {
            return '-';
        }
        $d = Carbon::parse($iso)->locale('fr');

        return $relatif ? $d->diffForHumans() : $d->isoFormat('D MMM YYYY [à] HH:mm');
    }

    /** Pourcentage arrondi (0 si le total est nul). */
    public static function pourcent(int|float|null $part, int|float|null $total): int
    {
        return $total ? (int) round(100 * (float) $part / (float) $total) : 0;
    }
}
