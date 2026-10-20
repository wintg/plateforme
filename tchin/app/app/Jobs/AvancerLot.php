<?php

namespace App\Jobs;

use App\Services\EnvoisMultiples;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Fait partir les lignes d'un multi-envoi, dans l'ordre (App\Services\EnvoisMultiples).
 * Jamais rejoué automatiquement : envois:avancer rattrape.
 */
class AvancerLot implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 115;

    public function __construct(public int $lotId) {}

    public function handle(): void
    {
        EnvoisMultiples::avancer($this->lotId);
    }
}
