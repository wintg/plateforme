<?php

namespace App\Console\Commands;

use App\Services\RetraitsArgent;
use Illuminate\Console\Command;

/** Chaque minute : les retraits Mobile Money en cours avancent (rattrapage). */
class AvancerRetraits extends Command
{
    protected $signature = 'retraits:avancer';

    protected $description = 'Fait avancer les retraits Mobile Money en cours (transfert, versement, statut PayDunya)';

    public function handle(): int
    {
        $n = RetraitsArgent::rattraper();
        if ($n) {
            $this->info($n.' retrait(s) terminé(s).');
        }

        return self::SUCCESS;
    }
}
