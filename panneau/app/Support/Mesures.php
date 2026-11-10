<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Les mesures des serveurs (table mesures_vps, lues chez Hostinger) mises en forme pour le tableau de bord :
 * séries par tranche (moyenne pour le processeur, la mémoire et le disque ; total pour le trafic), comparaisons avec la
 * période d'avant, activité heure par heure, projection après la bascule.
 */
class Mesures
{
    public const PERIODES = [
        '24h' => ['nom' => '24 h', 'duree' => 86400, 'tranches' => 24, 'format' => 'H\h'],
        '7j' => ['nom' => '7 jours', 'duree' => 604800, 'tranches' => 28, 'format' => 'D j'],
        '30j' => ['nom' => '30 jours', 'duree' => 2592000, 'tranches' => 30, 'format' => 'j/m'],
    ];

    /** Les points bruts d'un serveur entre deux instants. */
    public static function points(string $serveur, CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        return DB::table('mesures_vps')->where('serveur', $serveur)
            ->where('moment', '>=', $debut->format('Y-m-d H:i:s'))->where('moment', '<', $fin->format('Y-m-d H:i:s'))
            ->orderBy('moment')->get()->map(fn ($p) => (array) $p + ['t' => strtotime($p->moment.' UTC')])->all();
    }

    /** La série d'une période : une tranche par heure (24 h), par 6 h (7 jours) ou par jour (30 jours). */
    public static function serie(string $serveur, string $periode, int $decalage = 0): array
    {
        $p = self::PERIODES[$periode];
        $pas = intdiv($p['duree'], $p['tranches']);
        $fin = CarbonImmutable::now('UTC')->subSeconds($decalage * $p['duree']);
        $fin = $fin->setTimestamp(intdiv($fin->getTimestamp(), $pas) * $pas + $pas); // fin de la tranche en cours
        $debut = $fin->subSeconds($p['duree']);
        $tranches = [];
        for ($i = 0; $i < $p['tranches']; $i++) {
            $t = $debut->addSeconds($i * $pas);
            $tranches[$i] = ['debut' => $t, 'cpu' => [], 'ram' => [], 'disque' => [], 'entrant' => 0, 'sortant' => 0, 'n' => 0];
        }
        foreach (self::points($serveur, $debut, $fin) as $m) {
            $i = intdiv($m['t'] - $debut->getTimestamp(), $pas);
            if (! isset($tranches[$i])) {
                continue;
            }
            $tranches[$i]['cpu'][] = $m['cpu'];
            $tranches[$i]['ram'][] = $m['ram'];
            $tranches[$i]['disque'][] = $m['disque'];
            $tranches[$i]['entrant'] += $m['entrant'];
            $tranches[$i]['sortant'] += $m['sortant'];
            $tranches[$i]['n']++;
        }
        $moy = fn (array $v) => $v ? array_sum($v) / count($v) : null;

        return array_map(fn ($t) => [
            'debut' => $t['debut'], 'n' => $t['n'],
            'cpu' => $moy($t['cpu']), 'ram' => $moy($t['ram']), 'disque' => $moy($t['disque']),
            'entrant' => $t['entrant'], 'sortant' => $t['sortant'],
        ], array_values($tranches));
    }

    /** Résumé d'une série : moyennes, pic, totaux du trafic. */
    public static function resume(array $serie): array
    {
        $pleines = array_values(array_filter($serie, fn ($t) => $t['n'] > 0));
        $moy = fn (string $c) => $pleines ? array_sum(array_column($pleines, $c)) / count($pleines) : null;
        $pic = $pleines ? max(array_column($pleines, 'cpu')) : null;

        return [
            'cpu' => $moy('cpu'), 'ram' => $moy('ram'), 'disque' => $moy('disque'), 'pic_cpu' => $pic,
            'entrant' => array_sum(array_column($serie, 'entrant')), 'sortant' => array_sum(array_column($serie, 'sortant')),
            'points' => array_sum(array_column($serie, 'n')),
        ];
    }

    /** Activité du processeur sur 7 jours : [jour][heure] => moyenne (null si pas de mesure). */
    public static function activite(string $serveur): array
    {
        $fin = CarbonImmutable::now('UTC')->startOfDay()->addDay();
        $debut = $fin->subDays(7);
        $grille = [];
        $sommes = [];
        foreach (self::points($serveur, $debut, $fin) as $m) {
            $j = intdiv($m['t'] - $debut->getTimestamp(), 86400);
            $h = (int) gmdate('G', $m['t']);
            $sommes[$j][$h][] = $m['cpu'];
        }
        for ($j = 0; $j < 7; $j++) {
            for ($h = 0; $h < 24; $h++) {
                $v = $sommes[$j][$h] ?? [];
                $grille[$j][$h] = $v ? array_sum($v) / count($v) : null;
            }
        }

        return ['debut' => $debut, 'grille' => $grille];
    }

    /** La fiche Hostinger d'un serveur (forfait, taille), gardée par panneau:hostinger. */
    public static function fiche(string $serveur): array
    {
        return Cache::get("vps-fiche-$serveur", []) + ['plan' => 'KVM 4', 'cpus' => 4, 'memory' => 16384, 'disk' => 204800, 'bandwidth' => 16384000];
    }

    public static function dernier(string $serveur): ?array
    {
        $p = DB::table('mesures_vps')->where('serveur', $serveur)->orderByDesc('moment')->first();

        return $p ? (array) $p : null;
    }
}
