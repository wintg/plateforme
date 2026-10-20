<?php

namespace App\Console\Commands;

use App\Services\Sauvegarde;
use Illuminate\Console\Command;

/**
 * Sauvegarde automatique de la base.
 *
 * Jusqu'ici, rien n'était sauvegardé sans qu'un administrateur clique. Une nuit
 * sans clic était une nuit sans filet.
 */
class SauvegarderBase extends Command
{
    protected $signature = 'db:sauvegarder {--garder=14 : nombre de sauvegardes conservées}';

    protected $description = 'Écrit une sauvegarde SQL compressée de la base';

    public function handle(): int
    {
        try {
            $chemin = (new Sauvegarde)->creer();
        } catch (\Throwable $e) {
            $this->error('Sauvegarde impossible : '.$e->getMessage());

            return self::FAILURE;
        }

        $efface = Sauvegarde::elaguer(max(1, (int) $this->option('garder')));

        $this->info(basename($chemin).' — '.round(filesize($chemin) / 1024, 1).' Ko'
            .($efface ? ', '.$efface.' ancienne(s) supprimée(s)' : ''));

        return self::SUCCESS;
    }
}
