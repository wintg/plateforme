<?php

namespace App\Console\Commands;

use App\Services\Relances;
use Illuminate\Console\Command;

/** Les relances des clients des liens de paiement (18 oct. 2026), toutes les 10 minutes. */
class RelancerPaiements extends Command
{
    protected $signature = 'liens:relancer';

    protected $description = 'Relance les clients (formulaire non payé, paiement échoué) et constate les remises utilisées';

    public function handle(): int
    {
        $f = Relances::passer();
        $this->info('abandons '.$f['abandons'].', échecs '.$f['echecs'].', remises utilisées '.$f['usages']);

        return self::SUCCESS;
    }
}
