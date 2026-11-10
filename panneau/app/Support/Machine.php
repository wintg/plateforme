<?php

namespace App\Support;

/**
 * L'état du serveur lu directement dans /proc (sans lancer de commande) : disque, mémoire, charge, durée depuis le démarrage.
 * Chaque valeur peut manquer (null) : la page affiche alors « - ».
 */
class Machine
{
    public static function nom(): string
    {
        return (string) (gethostname() ?: 'serveur');
    }

    /** @return array{total:float,libre:float,utilise_pct:int}|null en Go */
    public static function disque(): ?array
    {
        $dossier = base_path();
        $total = @disk_total_space($dossier);
        $libre = @disk_free_space($dossier);
        if (! $total || $libre === false) {
            return null;
        }

        return [
            'total' => $total / 1073741824,
            'libre' => $libre / 1073741824,
            'utilise_pct' => (int) round(100 - $libre * 100 / $total),
        ];
    }

    /** @return array{total:float,dispo:float,utilise_pct:int}|null en Go */
    public static function memoire(): ?array
    {
        $texte = @file_get_contents('/proc/meminfo');
        if (! $texte || ! preg_match('/MemTotal:\s+(\d+)/', $texte, $t) || ! preg_match('/MemAvailable:\s+(\d+)/', $texte, $d)) {
            return null;
        }
        $total = (int) $t[1];
        $dispo = (int) $d[1];

        return [
            'total' => $total / 1048576,
            'dispo' => $dispo / 1048576,
            'utilise_pct' => (int) round(100 - $dispo * 100 / max(1, $total)),
        ];
    }

    /** @return array{une:float,cinq:float,quinze:float,coeurs:int,pct:int}|null */
    public static function charge(): ?array
    {
        $texte = @file_get_contents('/proc/loadavg');
        if (! $texte) {
            return null;
        }
        [$une, $cinq, $quinze] = array_map('floatval', array_slice(explode(' ', $texte), 0, 3));
        $cpu = (string) @file_get_contents('/proc/cpuinfo');
        $coeurs = max(1, substr_count($cpu, "\nprocessor") + (str_starts_with($cpu, 'processor') ? 1 : 0));

        return [
            'une' => $une, 'cinq' => $cinq, 'quinze' => $quinze, 'coeurs' => $coeurs,
            'pct' => (int) min(100, round($cinq * 100 / $coeurs)),
        ];
    }

    /** Secondes depuis le démarrage. */
    public static function allume(): ?int
    {
        $texte = @file_get_contents('/proc/uptime');

        return $texte ? (int) explode(' ', $texte)[0] : null;
    }

    /** « 3 j 4 h », « 5 h 12 min », « 7 min ». */
    public static function duree(?int $secondes): string
    {
        if ($secondes === null) {
            return '-';
        }
        $j = intdiv($secondes, 86400);
        $h = intdiv($secondes % 86400, 3600);
        $m = intdiv($secondes % 3600, 60);

        return $j > 0 ? "{$j} j {$h} h" : ($h > 0 ? "{$h} h {$m} min" : "{$m} min");
    }

    /** Un nombre à la française (« 4,2 »). */
    public static function nombre(?float $n, int $decimales = 1): string
    {
        return $n === null ? '-' : number_format($n, $decimales, ',', ' ');
    }
}
