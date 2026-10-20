<?php

namespace App\Console\Commands;

use App\Services\Transferts;
use Illuminate\Console\Command;

/**
 * Chaque minute : les transferts Mobile Money → Mobile Money dont le paiement
 * tarde (relu chez PayDunya, abandonné après 30 min), et ceux payés dont le
 * versement n'a pas démarré (App\Services\Transferts). Les versements eux-mêmes
 * sont rattrapés par retraits:avancer.
 */
class AvancerTransferts extends Command
{
    protected $signature = 'transferts:avancer';

    protected $description = 'Fait avancer les transferts Mobile Money → Mobile Money de l’espace connecté';

    public function handle(): int
    {
        $n = Transferts::rattraper();
        if ($n) {
            $this->info($n.' transfert(s) repris.');
        }

        return self::SUCCESS;
    }
}
