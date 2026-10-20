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
        do {
            foreach (PaiementVisage::where('statut', 'analyse')->orderBy('id')->limit(5)->get() as $p) {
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
                try {
                    $this->line('Visage #'.$e->id.' → '.\App\Services\EnrolementVisage::traiter($e));
                } catch (\Throwable $ex) {
                    Log::error('Visage #'.$e->id.' : '.$ex->getMessage());
                }
            }
            usleep(200000);
        } while (microtime(true) < $fin);

        return self::SUCCESS;
    }
}
