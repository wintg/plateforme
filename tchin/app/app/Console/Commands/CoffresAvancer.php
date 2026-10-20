<?php

namespace App\Console\Commands;

use App\Services\Coffres;
use Illuminate\Console\Command;

/** Le coffre (20 oct. 2026), chaque minute : les dépôts à demander, ceux qui attendent, les coffres à ouvrir. */
class CoffresAvancer extends Command
{
    protected $signature = 'coffres:avancer';

    protected $description = 'Demande les dépôts des coffres, suit leurs paiements et ouvre les coffres arrivés à leur date';

    public function handle(): int
    {
        $n = Coffres::avancer();
        if ($n) {
            $this->line($n.' opération(s).');
        }

        return self::SUCCESS;
    }
}
