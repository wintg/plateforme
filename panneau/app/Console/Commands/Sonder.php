<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Vérifie tous les sites Wintg en même temps (config/sondes.php) et note le résultat. Lancée chaque minute.
 */
class Sonder extends Command
{
    protected $signature = 'panneau:sonder';

    protected $description = 'Vérifier les sites Wintg (en ligne, temps de réponse)';

    public function handle(): int
    {
        $services = config('sondes.services', []);
        $delai = (int) config('sondes.delai_s', 10);
        $debuts = [];

        $reponses = Http::pool(function (Pool $pool) use ($services, $delai, &$debuts) {
            foreach ($services as $s) {
                $debuts[$s['cle']] = microtime(true);
                $pool->as($s['cle'])->withUserAgent('WintgPanneau/1.0 (+https://wintg.org)')
                    ->timeout($delai)->connectTimeout(5)->withOptions(['allow_redirects' => ['max' => 3]])
                    ->get($s['url']);
            }
        });

        $maintenant = now();
        $lignes = [];
        foreach ($services as $s) {
            $r = $reponses[$s['cle']] ?? null;
            $ok = $r instanceof \Illuminate\Http\Client\Response && $r->status() >= 200 && $r->status() < 400;
            $ms = $r instanceof \Illuminate\Http\Client\Response && $r->transferStats
                ? (int) round($r->transferStats->getTransferTime() * 1000)
                : (int) round((microtime(true) - $debuts[$s['cle']]) * 1000);
            $lignes[] = [
                'service' => $s['cle'],
                'ok' => $ok,
                'code' => $r instanceof \Illuminate\Http\Client\Response ? $r->status() : 0,
                'ms' => min($ms, 600000),
                'created_at' => $maintenant,
            ];
        }
        DB::table('sondes')->insert($lignes);
        DB::table('sondes')->where('created_at', '<', now()->subDays((int) config('sondes.garder_jours', 8)))->delete();

        $enPanne = collect($lignes)->where('ok', false)->pluck('service')->implode(', ');
        $this->line(count($lignes).' sites vérifiés'.($enPanne ? " ; en panne : {$enPanne}" : ''));

        return self::SUCCESS;
    }
}
