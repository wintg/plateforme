<?php

namespace App\Console\Commands;

use App\Models\PaiementVisage;
use App\Services\PaiementsVisage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Le moteur du paiement par visage (20 oct. 2026) : un client attend devant le TPE.
 *
 * Planifiée chaque minute, elle guette les demandes toutes les 0,2 s pendant toute la minute.
 * Pas de verrou de chevauchement (il faisait sauter une minute entière) : chaque paiement est
 * pris par un seul processus (App\Services\PaiementsVisage::traiter, statut « traitement »).
 */
class TpeVisage extends Command
{
    protected $signature = 'tpe:visage {--veille=59 : secondes pendant lesquelles guetter}';

    protected $description = 'Reconnaît les visages présentés aux TPE et fait les paiements';

    public function handle(): int
    {
        if (! PaiementsVisage::pret()) {
            return self::SUCCESS;
        }
        $fin = microtime(true) + max(0, (int) $this->option('veille'));
        // 21 oct. 2026 : 5 lectures par seconde en continu chargeaient le serveur. Rapide (0,2 s) tant qu'il y a
        // du travail ou un paiement récent ; au calme, une lecture toutes les 0,7 s.
        $calme = 0;
        do {
            $travail = false;
            foreach (PaiementVisage::where('statut', 'analyse')->orderBy('id')->limit(5)->get() as $p) {
                $travail = true;
                try {
                    $this->line('TPE #'.$p->id.' → '.PaiementsVisage::traiter($p));
                } catch (\Throwable $e) {
                    Log::error('Paiement visage #'.$p->id.' : '.$e->getMessage());
                    foreach ($p->images ?? [] as $c) {
                        Storage::disk('local')->delete($c);
                    }
                    $p->forceFill(['statut' => 'refuse', 'motif' => 'Le paiement n’a pas pu se faire. Relancez.', 'images' => null, 'traite_le' => now()])->save();
                }
            }
            // Les visages à enregistrer : quelques secondes de moins qu'avec kyc:verifier (pris une seule fois).
            foreach (\App\Models\VisagePaiement::where('statut', 'analyse')->orderBy('id')->limit(3)->get() as $e) {
                $travail = true;
                try {
                    $this->line('Visage #'.$e->id.' → '.\App\Services\EnrolementVisage::traiter($e));
                } catch (\Throwable $ex) {
                    Log::error('Visage #'.$e->id.' : '.$ex->getMessage());
                }
            }
            $calme = $travail ? 0 : $calme + 1;
            if ($calme > 0 && $calme % 25 === 0 && PaiementVisage::where('created_at', '>', now()->subMinutes(2))->exists()) {
                $calme = 0; // un paiement vient d'être lancé : on reste vif
            }
            usleep($calme > 25 ? 700000 : 200000);
        } while (microtime(true) < $fin);

        return self::SUCCESS;
    }
}
