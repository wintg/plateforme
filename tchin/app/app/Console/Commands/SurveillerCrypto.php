<?php

namespace App\Console\Commands;

use App\Services\DepotsCrypto;
use Illuminate\Console\Command;

/**
 * Surveille la blockchain TRON pour les dépôts en cours (App\Services\DepotsCrypto).
 * Lancée chaque minute par le planificateur ; avec --veille=50 elle refait une
 * passe toutes les 15 secondes pendant 50 secondes, pour qu'un dépôt soit
 * crédité moins d'une minute après sa confirmation.
 */
class SurveillerCrypto extends Command
{
    protected $signature = 'crypto:surveiller {--veille=0 : secondes pendant lesquelles répéter les passes}';

    protected $description = 'Crédite les dépôts TRON reçus et les rapatrie vers le portefeuille principal';

    public function handle(): int
    {
        // Toutes les 3 s, les dépôts attendus (crédit en moins de 15 s, 17 oct. 2026) ;
        // toutes les 15 s, la passe complète (renvois au principal, adresses fixes).
        $fin = time() + (int) $this->option('veille');
        $complete = 0;
        do {
            $n = 0;
            if (time() >= $complete) {
                $complete = time() + 15;
                $n += DepotsCrypto::surveiller();
                // BNB Chain et Solana (29 sept. 2026) : séparé, une panne de l'un ne gêne pas l'autre.
                try {
                    $n += \App\Services\DepotsChaines::surveiller();
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Surveillance BNB/SOL : '.$e->getMessage());
                }
            } else {
                $n += DepotsCrypto::surveillerAttendus();
                try {
                    $n += \App\Services\DepotsChaines::surveillerAttendus();
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Passe rapide BNB/SOL : '.$e->getMessage());
                }
            }
            // TON (17 oct. 2026) : les transactions du principal, à chaque passe.
            try {
                $n += \App\Services\DepotsTon::surveiller();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Surveillance TON : '.$e->getMessage());
            }
            if ($n) {
                $this->info($n.' dépôt(s) crédité(s).');
            }
            if (time() + 3 > $fin) {
                break;
            }
            sleep(3);
        } while (true);

        return self::SUCCESS;
    }
}
