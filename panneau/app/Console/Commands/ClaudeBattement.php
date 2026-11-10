<?php

namespace App\Console\Commands;

use App\Http\Controllers\ClaudeController;
use App\Models\Reglage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Chaque minute : redonne la clé API au service Claude s'il ne l'a plus (après un redémarrage), pour que les tâches
 * planifiées puissent tourner la nuit. La clé ne passe que par 127.0.0.1.
 */
class ClaudeBattement extends Command
{
    protected $signature = 'panneau:claude-battement';

    protected $description = 'Redonner la clé API au service Claude local si besoin';

    public function handle(): int
    {
        $cle = Reglage::secret(ClaudeController::CLE);
        if (! $cle) {
            return self::SUCCESS;
        }
        $service = Http::baseUrl((string) config('services.claude.url'))
            ->withHeaders(['x-wintg-secret' => (string) config('services.claude.secret')])
            ->connectTimeout(2)->timeout(5);
        try {
            if (! $service->get('/sante')->json('cle')) {
                $service->post('/cle', ['cle' => $cle]);
            }
        } catch (\Throwable) {
            // Service arrêté : on réessaie à la minute suivante
        }

        return self::SUCCESS;
    }
}
