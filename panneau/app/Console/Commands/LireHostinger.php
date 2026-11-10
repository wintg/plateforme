<?php

namespace App\Console\Commands;

use App\Support\Hostinger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Toutes les 30 min : lit chez Hostinger les mesures des serveurs (processeur, mémoire, disque, trafic entrant et sortant)
 * et la fiche de chacun (forfait, taille). La première fois, remonte 30 jours en arrière. Garde 90 jours.
 */
class LireHostinger extends Command
{
    protected $signature = 'panneau:hostinger';

    protected $description = 'Lire les mesures des serveurs chez Hostinger';

    public function handle(): int
    {
        if (! Hostinger::client()) {
            $this->warn('Pas de jeton Hostinger (feuille Connecteurs du volet Claude).');

            return self::SUCCESS;
        }
        foreach (config('serveurs') as $cle => $s) {
            $fiche = Hostinger::fiche($s['id']);
            if ($fiche) {
                Cache::forever("vps-fiche-$cle", $fiche);
            }
            $dernier = DB::table('mesures_vps')->where('serveur', $cle)->max('moment');
            $debut = $dernier ? now()->parse($dernier)->subHours(2) : now()->subDays(30);
            $ajoutes = 0;
            // Par tranches de 7 jours (l'API répond plus vite sur de petites périodes)
            for ($d = $debut->copy(); $d < now(); $d = $d->copy()->addDays(7)) {
                $points = Hostinger::mesures($s['id'], $d, min($d->copy()->addDays(7), now()));
                if ($points === null) {
                    $this->warn("$cle : mesures indisponibles");
                    break;
                }
                $lignes = [];
                foreach ($points as $moment => $p) {
                    $lignes[] = [
                        'serveur' => $cle, 'moment' => date('Y-m-d H:i:s', $moment),
                        'cpu' => (float) ($p['cpu'] ?? 0), 'ram' => (int) ($p['ram'] ?? 0), 'disque' => (int) ($p['disque'] ?? 0),
                        'entrant' => (int) ($p['entrant'] ?? 0), 'sortant' => (int) ($p['sortant'] ?? 0), 'uptime' => (int) ($p['uptime'] ?? 0),
                    ];
                }
                foreach (array_chunk($lignes, 200) as $lot) {
                    DB::table('mesures_vps')->upsert($lot, ['serveur', 'moment'], ['cpu', 'ram', 'disque', 'entrant', 'sortant', 'uptime']);
                }
                $ajoutes += count($lignes);
            }
            $this->info("$cle : $ajoutes points");
        }
        DB::table('mesures_vps')->where('moment', '<', now()->subDays(90))->delete();

        return self::SUCCESS;
    }
}
