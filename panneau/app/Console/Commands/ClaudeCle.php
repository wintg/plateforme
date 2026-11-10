<?php

namespace App\Console\Commands;

use App\Http\Controllers\ClaudeController;
use App\Models\Reglage;
use App\Services\Alerte;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Pose (ou remplace) la clé API Claude du volet, depuis le serveur. Elle se tape sans s'afficher (ou arrive par l'entrée
 * standard), est gardée chiffrée dans la base et n'est jamais réaffichée.
 */
class ClaudeCle extends Command
{
    protected $signature = 'panneau:claude-cle {--stdin : lire la clé sur l’entrée standard}';

    protected $description = 'Poser ou remplacer la clé API Claude du volet (saisie cachée)';

    public function handle(): int
    {
        $cle = trim($this->option('stdin') ? (string) fgets(STDIN) : (string) $this->secret('Clé API Claude (sk-ant-…)'));
        if (! preg_match('/^sk-ant-[A-Za-z0-9_\-]{20,300}$/', $cle)) {
            $this->error('Une clé API Claude commence par « sk-ant- ».');

            return self::FAILURE;
        }
        Reglage::poserSecret(ClaudeController::CLE, $cle);
        Cache::forget('claude-modeles');
        Alerte::envoyer('🔑 Clé API Claude remplacée depuis le serveur.');
        $this->info('Clé enregistrée (chiffrée).');

        return self::SUCCESS;
    }
}
