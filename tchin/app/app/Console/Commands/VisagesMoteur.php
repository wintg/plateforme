<?php

namespace App\Console\Commands;

use App\Services\MoteurVisages;
use Illuminate\Console\Command;

/**
 * Le moteur résident des visages (20 oct. 2026) : chaque minute, le relancer s'il est tombé et le
 * remettre à jour avec la base (App\Services\MoteurVisages).
 */
class VisagesMoteur extends Command
{
    protected $signature = 'visages:moteur {--arreter : arrêter le moteur (il est relancé à la minute suivante)}';

    protected $description = 'Lance et synchronise le moteur résident des visages';

    public function handle(): int
    {
        if (! file_exists(base_path('scripts/kyc/.venv/pyvenv.cfg'))) {
            return self::SUCCESS;
        }
        if ($this->option('arreter')) {
            $pid = trim((string) @shell_exec('pgrep -f '.escapeshellarg('moteur_visages.py')));
            foreach (array_filter(explode("\n", $pid)) as $p) {
                @posix_kill((int) $p, 15);
            }
            $this->line('Arrêté.');

            return self::SUCCESS;
        }
        if (! MoteurVisages::demarrer()) {
            $this->error('Le moteur ne démarre pas.');

            return self::FAILURE;
        }
        $ok = MoteurVisages::synchroniser();
        $p = MoteurVisages::ping();
        $this->line(($ok ? 'À jour' : 'Synchronisation incomplète').' : '.($p['taille'] ?? 0).' visage(s) en mémoire.');

        return self::SUCCESS;
    }
}
