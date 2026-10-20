<?php

namespace App\Console\Commands;

use App\Models\KycSubmission;
use App\Services\VerificationAuto;
use Illuminate\Console\Command;

/**
 * La vérification automatique des dossiers KYC en attente.
 *
 * Chaque dossier passe par scripts/kyc/verifier.py (OpenCV + RapidOCR, sur
 * le serveur, sans IA en ligne) ; son rapport est rangé dans le dossier et,
 * en mode automatique, il est approuvé ou refusé avec la raison
 * (App\Services\VerificationAuto).
 *
 * Planifiée chaque minute avec `--veille=50` : elle guette les nouveaux
 * dossiers toutes les 2 secondes pendant 50 s, pour qu'un marchand ait son
 * verdict quelques secondes après l'envoi (le site lui-même ne peut pas lancer
 * le moteur).
 */
class VerifierKyc extends Command
{
    protected $signature = 'kyc:verifier
                            {dossier? : l\'identifiant d\'un dossier précis (repassé même s\'il l\'a déjà été)}
                            {--essai : analyse et affiche, sans rien enregistrer ni décider}
                            {--veille=0 : secondes pendant lesquelles guetter les nouveaux dossiers}';

    protected $description = 'Vérifie automatiquement les dossiers KYC en attente';

    public function handle(): int
    {
        if (! VerificationAuto::pret()) {
            if ($this->argument('dossier') || $this->option('essai')) {
                $this->warn('Le moteur de vérification n’est pas installé (scripts/kyc/.venv).');
            }

            return self::SUCCESS;
        }

        if ($id = $this->argument('dossier')) {
            $kyc = KycSubmission::find($id);
            if (! $kyc) {
                $this->error('Dossier #'.$id.' introuvable.');

                return self::FAILURE;
            }
            $this->option('essai') ? $this->essai($kyc) : $this->traiter($kyc);

            return self::SUCCESS;
        }

        if (! $this->option('essai')) {
            try {
                \App\Services\VerificationsApi::entretenir();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('KYC API, entretien : '.$e->getMessage());
            }
        }

        $fin = microtime(true) + max(0, (int) $this->option('veille'));
        do {
            if (VerificationAuto::mode() !== 'desactivee') {
                $dossiers = KycSubmission::where('status', 'pending')->whereNull('auto_verifie_le')
                    ->orderBy('id')->limit(3)->get();
                foreach ($dossiers as $kyc) {
                    $this->option('essai') ? $this->essai($kyc) : $this->traiter($kyc);
                }
            }
            // Les visages pour le paiement par visage (17 oct. 2026) : quelques secondes après l'envoi.
            if (! $this->option('essai') && \App\Services\EnrolementVisage::pret()) {
                foreach (\App\Models\VisagePaiement::where('statut', 'analyse')->orderBy('id')->limit(3)->get() as $e) {
                    $this->line('Visage #'.$e->id.' → '.\App\Services\EnrolementVisage::traiter($e));
                }
            }
            // Les vérifications de l'API (17 oct. 2026) : toujours analysées, quel que soit le mode du KYC Tchin.
            if (! $this->option('essai')) {
                $api = \App\Models\KycApiVerification::where('statut', 'soumis')->where('env', 'live')->orderBy('id')->limit(3)->get();
                foreach ($api as $v) {
                    \App\Services\VerificationsApi::analyser($v);
                    $this->line('API #'.$v->id.' → '.$v->fresh()->statut);
                }
            }
            if (microtime(true) >= $fin) {
                break;
            }
            sleep(2);
        } while (true);

        return self::SUCCESS;
    }

    private function traiter(KycSubmission $kyc): void
    {
        $fait = VerificationAuto::traiter($kyc);
        $kyc->refresh();
        $this->line('#'.$kyc->id.' → '.$fait.($kyc->review_note ? ' — '.$kyc->review_note : ''));
    }

    private function essai(KycSubmission $kyc): void
    {
        $rapport = VerificationAuto::analyser($kyc, VerificationAuto::mode() === 'automatique', $erreur);
        if ($rapport === null) {
            $this->error('#'.$kyc->id.' : '.$erreur);

            return;
        }
        $this->line('#'.$kyc->id.' → '.$rapport['decision'].' (score '.$rapport['score'].')'
            .($rapport['motif'] ? ' — '.$rapport['motif'] : ''));
        foreach ($rapport['controles'] as $c) {
            $this->line('    '.str_pad($c['etat'], 7).' '.$c['libelle'].($c['detail'] ? ' · '.$c['detail'] : ''));
        }
    }
}
