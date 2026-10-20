<?php

namespace App\Console\Commands;

use App\Services\EnvoisMultiples;
use Illuminate\Console\Command;

/** Chaque minute : les multi-envois en cours qui ne bougent plus reprennent. */
class AvancerEnvois extends Command
{
    protected $signature = 'envois:avancer';

    protected $description = 'Fait avancer les multi-envois en cours (rattrapage)';

    public function handle(): int
    {
        $n = EnvoisMultiples::rattraper();
        if ($n) {
            $this->info($n.' multi-envoi(s) terminé(s).');
        }

        return self::SUCCESS;
    }
}
