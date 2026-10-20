<?php

namespace App\Jobs;

use App\Services\RetraitsArgent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Fait avancer un retrait Mobile Money d'une étape (App\Services\RetraitsArgent).
 * Jamais rejoué automatiquement : c'est retraits:avancer qui rattrape, en
 * relisant toujours le vrai statut chez PayDunya avant d'agir.
 */
class AvancerRetraitArgent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 115;

    public function __construct(public int $retraitId) {}

    public function handle(): void
    {
        RetraitsArgent::avancer($this->retraitId);
    }
}
