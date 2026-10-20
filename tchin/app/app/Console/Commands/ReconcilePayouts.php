<?php

namespace App\Console\Commands;

use App\Services\PayoutReconciler;
use Illuminate\Console\Command;

class ReconcilePayouts extends Command
{
    protected $signature = 'payouts:reconcile';

    protected $description = 'Met à jour le statut des retraits en attente (success → completed, failed → remboursé) via PayDunya.';

    public function handle(PayoutReconciler $reconciler): int
    {
        $r = $reconciler->run();
        $this->info("Retraits vérifiés: {$r['checked']} · complétés: {$r['completed']} · échoués/remboursés: {$r['failed']} · encore en attente: {$r['pending']}");

        return self::SUCCESS;
    }
}
