<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * La carte d'état des sites Wintg : une ligne par site, une case par heure sur les 24 dernières heures.
 * Case : « bon » (toutes les vérifications en ligne et rapides), « lent », « incident » (au moins un échec), « vide ».
 */
class EtatServices
{
    public const HEURES = 24;

    /** @return array{services: array<int, array>, en_panne: int, mesure: ?string} */
    public static function carte(): array
    {
        $services = config('sondes.services', []);
        $lent = (int) config('sondes.lent_ms', 1500);
        $debut = now()->startOfHour()->subHours(self::HEURES - 1);

        $agregats = DB::table('sondes')
            ->where('created_at', '>=', $debut)
            ->selectRaw("service, strftime('%Y-%m-%d %H', created_at) as heure, count(*) as n, sum(ok) as bons, avg(ms) as ms")
            ->groupBy('service', 'heure')
            ->get()
            ->groupBy('service');

        $derniers = DB::table('sondes as s')
            ->whereRaw('s.id = (select max(id) from sondes where service = s.service)')
            ->get()->keyBy('service');

        $lignes = [];
        $enPanne = 0;
        foreach ($services as $s) {
            $parHeure = ($agregats[$s['cle']] ?? collect())->keyBy('heure');
            $cases = [];
            for ($i = 0; $i < self::HEURES; $i++) {
                $h = $debut->copy()->addHours($i)->format('Y-m-d H');
                $a = $parHeure[$h] ?? null;
                $cases[] = match (true) {
                    ! $a => 'vide',
                    (int) $a->bons < (int) $a->n => 'incident',
                    (float) $a->ms >= $lent => 'lent',
                    default => 'bon',
                };
            }
            $d = $derniers[$s['cle']] ?? null;
            $etat = ! $d ? 'inconnu' : (! $d->ok ? 'panne' : ((int) $d->ms >= $lent ? 'lent' : 'ok'));
            if ($etat === 'panne') {
                $enPanne++;
            }
            $lignes[] = [
                'cle' => $s['cle'],
                'nom' => $s['nom'],
                'etat' => $etat,
                'ms' => $d ? (int) $d->ms : null,
                'cases' => $cases,
            ];
        }

        $derniere = DB::table('sondes')->max('created_at');

        return ['services' => $lignes, 'en_panne' => $enPanne, 'mesure' => $derniere];
    }
}
