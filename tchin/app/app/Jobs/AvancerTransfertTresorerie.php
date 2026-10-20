<?php

namespace App\Jobs;

use App\Services\TresoreriePaydunya;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Fait avancer un transfert entre comptes PayDunya (App\Services\TresoreriePaydunya).
 * Jamais rejoué automatiquement : recharges:transferer rattrape chaque minute.
 */
class AvancerTransfertTresorerie implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 115;

    public function __construct(public int $transfertId) {}

    public function handle(): void
    {
        TresoreriePaydunya::avancer($this->transfertId);
    }
}
