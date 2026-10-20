<?php

namespace App\Jobs;

use App\Models\AbonnementPush;
use App\Services\WebPush;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Pousse une notification sur chaque appareil abonné d'un compte. Passe par la
 * file (queue:work) : un paiement confirmé n'attend jamais les services push.
 * Un abonnement que le service dit disparu (404, 410) est effacé.
 */
class EnvoyerPush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(
        public int $userId,
        public array $message,
        public string $urgence = 'normal',
    ) {}

    /** Rend le nombre d'appareils atteints (pour l'essai depuis les Paramètres). */
    public function handle(): int
    {
        $atteints = 0;
        foreach (AbonnementPush::where('user_id', $this->userId)->get() as $abonnement) {
            $code = WebPush::envoyer($abonnement, $this->message, $this->urgence);

            if (in_array($code, [404, 410], true)) {
                $abonnement->delete();
            } elseif ($code >= 200 && $code < 300) {
                $abonnement->forceFill(['dernier_envoi' => now()])->save();
                $atteints++;
            } elseif ($code) {
                Log::info('Push #'.$abonnement->id.' : le service a répondu '.$code);
            }
        }

        return $atteints;
    }
}
