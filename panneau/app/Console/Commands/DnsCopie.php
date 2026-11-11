<?php

namespace App\Console\Commands;

use App\Support\Pdns;
use Illuminate\Console\Command;

/**
 * Toutes les 15 min : copie les zones de Hostinger sur nos serveurs de noms (PowerDNS ici). Seules les zones qui ont
 * changé sont envoyées ; --forcer renvoie tout (une fois par nuit).
 */
class DnsCopie extends Command
{
    protected $signature = 'panneau:dns-copie {domaine? : un seul domaine} {--forcer : tout renvoyer, même sans changement}';

    protected $description = 'Copier les zones DNS de Hostinger sur nos serveurs de noms';

    public function handle(): int
    {
        if (! Pdns::client()) {
            $this->warn('Nos serveurs de noms ne sont pas installés ici (PDNS_CLE absent).');

            return self::SUCCESS;
        }
        if ($d = $this->argument('domaine')) {
            $e = Pdns::copier(strtolower($d), (bool) $this->option('forcer'));
            $e ? $this->error($e) : $this->info($d.' : copiée.');

            return $e ? self::FAILURE : self::SUCCESS;
        }
        $b = Pdns::copierTout((bool) $this->option('forcer'));
        $this->info($b['zones'].' zone(s) à jour.');
        foreach ($b['erreurs'] as $dom => $e) {
            $this->warn($dom.' : '.$e);
        }

        return $b['erreurs'] ? self::FAILURE : self::SUCCESS;
    }
}
