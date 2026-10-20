<?php

namespace App\Notifications\Canaux;

use App\Jobs\EnvoyerPush;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Le canal « push » des notifications Laravel : il confie l'envoi à la file
 * (App\Jobs\EnvoyerPush). La notification fournit toPush() et, au besoin,
 * urgencePush() (« high » pour l'argent qui bouge).
 */
class CanalPush
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toPush')) {
            return;
        }

        // Le push est un plus : il ne fait jamais échouer la notification.
        try {
            $urgence = method_exists($notification, 'urgencePush') ? $notification->urgencePush() : 'normal';
            EnvoyerPush::dispatch((int) $notifiable->getKey(), $notification->toPush($notifiable), $urgence);
        } catch (\Throwable $e) {
            Log::warning('Push #'.$notifiable->getKey().' non mis en file : '.$e->getMessage());
        }
    }
}
