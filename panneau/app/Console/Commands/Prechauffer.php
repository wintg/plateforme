<?php

namespace App\Console\Commands;

use App\Support\Adresses;
use App\Support\Dns;
use App\Support\Memoire;
use App\Support\Php;
use App\Support\ServeursNoms;
use Illuminate\Console\Command;

/**
 * Toutes les 5 min, en arrière-plan : prépare les données lentes (API Hostinger, résolveur public, serveurs DNS
 * interrogés un à un) pour que les pages du panneau s'affichent sans les attendre.
 */
class Prechauffer extends Command
{
    protected $signature = 'panneau:prechauffer {--domaines : aussi la page de chaque domaine (Administration DNS)}';

    protected $description = 'Préparer d’avance les données lentes des pages du panneau';

    public function handle(): int
    {
        $t = microtime(true);
        $domaines = Dns::domaines(true);
        Memoire::calculer('ip-hostinger', fn () => Adresses::lireHostinger());
        if ((Memoire::age('php-net') ?? PHP_INT_MAX) > 21600) {
            Memoire::calculer('php-net', fn () => Php::lirePhpNet());
        }
        if ($domaines !== null) {
            Adresses::resoutTous(array_column($domaines, 'domaine'));
            Memoire::calculer('ns-serveurs', fn () => ServeursNoms::calculerServeurs());
            if ($this->option('domaines')) {
                foreach (array_column($domaines, 'domaine') as $d) {
                    Dns::page($d, true);
                }
            }
        }
        $this->info('Prêt en '.round(microtime(true) - $t, 1).' s.');

        return self::SUCCESS;
    }
}
