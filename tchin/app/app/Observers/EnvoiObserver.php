<?php

namespace App\Observers;

use App\Models\Envoi;
use App\Services\NotificationEquipe;
use Illuminate\Support\Facades\Log;

/**
 * Tient l'équipe au courant des envois publics.
 *
 * Il n'y a pas de marchand à prévenir ici — l'expéditeur suit son opération sur
 * sa page de suivi. En revanche l'équipe doit voir passer chaque envoi, et
 * surtout être alertée quand l'un d'eux se bloque après encaissement.
 */
class EnvoiObserver
{
    public function created(Envoi $e): void
    {
        app(NotificationEquipe::class)->envoi($e);
    }

    public function updated(Envoi $e): void
    {
        if (! $e->wasChanged('status')) {
            return;
        }

        try {
            app(NotificationEquipe::class)->envoi($e);
        } catch (\Throwable $ex) {
            Log::warning('Notification equipe envoi '.$e->reference.' : '.$ex->getMessage());
        }
    }
}
