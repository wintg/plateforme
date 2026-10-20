<?php

namespace App\Console\Commands;

use App\Services\RapportsLiens;
use Illuminate\Console\Command;

/** Le rapport du soir des liens de paiement (18 oct. 2026), à 20 h 30. */
class RapportLiensCommande extends Command
{
    protected $signature = 'liens:rapport {--compte= : un seul marchand (essai)}';

    protected $description = 'Envoie le rapport du jour (PDF + CSV + conseils de Letou) aux marchands actifs sur leurs liens';

    public function handle(): int
    {
        $n = RapportsLiens::envoyer(null, $this->option('compte') ? (int) $this->option('compte') : null);
        $this->info($n.' rapport(s) envoyé(s)');

        return self::SUCCESS;
    }
}
