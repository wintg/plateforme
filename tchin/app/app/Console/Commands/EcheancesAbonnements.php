<?php

namespace App\Console\Commands;

use App\Services\Echeances;
use Illuminate\Console\Command;

/** Les échéances des abonnements v2 : prévenir 3 jours avant, demander le jour J, arrêter 3 jours après (App\Services\Echeances). */
class EcheancesAbonnements extends Command
{
    protected $signature = 'subscriptions:echeances';

    protected $description = 'Abonnements v2 : rappels, demandes Mobile Money, fin des échéances non payées.';

    public function handle(): int
    {
        $n = Echeances::passer();
        $this->info($n['preparees'].' préparée(s), '.$n['poussees'].' demande(s) envoyée(s), '.$n['expirees'].' arrêté(s)');

        return self::SUCCESS;
    }
}
