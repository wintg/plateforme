<?php

namespace App\Console\Commands;

use App\Services\RechargesCroisees;
use App\Services\TresoreriePaydunya;
use Illuminate\Console\Command;

/**
 * Rattrape les recharges faites depuis un autre pays dont le transfert vers le
 * solde rechargé n'a pas encore eu lieu (App\Services\RechargesCroisees), et
 * les transferts entre comptes PayDunya pas encore faits (TresoreriePaydunya).
 * Planifiée chaque minute.
 */
class TransfererRecharges extends Command
{
    protected $signature = 'recharges:transferer';

    protected $description = 'Transfère vers le solde rechargé les recharges payées depuis un autre pays';

    public function handle(): int
    {
        $n = RechargesCroisees::rattraper();
        if ($n) {
            $this->info($n.' recharge(s) transférée(s).');
        }
        $m = TresoreriePaydunya::rattraper();
        if ($m) {
            $this->info($m.' transfert(s) PayDunya fait(s).');
        }

        return self::SUCCESS;
    }
}
