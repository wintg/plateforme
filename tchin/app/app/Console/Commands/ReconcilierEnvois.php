<?php

namespace App\Console\Commands;

use App\Models\Envoi;
use App\Services\EnvoiArgent;
use App\Services\Paydunya;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Rattrape les envois restés en route.
 *
 * Un envoi peut se figer à trois endroits, et rien ne le débloquait :
 *
 *  - « versement en cours » : PayDunya a accepté le décaissement en `pending`
 *    puis l'a confirmé de son côté, sans que personne ne repasse le lire. Le
 *    destinataire est payé, mais notre page affiche encore « en cours ».
 *  - « en attente de paiement » : la facture a expiré ou a été annulée. Rien
 *    n'a été prélevé, mais l'envoi reste affiché comme vivant.
 *  - « paiement reçu » : l'encaissement a abouti et le versement n'est jamais
 *    parti — un processus interrompu au mauvais moment. C'est le cas grave :
 *    l'argent est chez nous et personne ne l'attend plus.
 *
 * L'équivalent existait déjà pour les décaissements marchands
 * (`payouts:reconcile`), mais il travaille sur la table `transactions` et ne
 * voit pas les envois.
 */
class ReconcilierEnvois extends Command
{
    protected $signature = 'envois:reconcile
        {--essai : montre ce qui serait fait, sans rien changer}';

    protected $description = 'Rattrape les envois d’argent restés en cours';

    public function handle(Paydunya $paydunya, EnvoiArgent $envois): int
    {
        $essai = (bool) $this->option('essai');
        $faits = ['termine' => 0, 'echoue' => 0, 'a_rembourser' => 0, 'verse' => 0, 'inchange' => 0];

        $enCours = Envoi::whereIn('status', [Envoi::EN_ATTENTE, Envoi::PAYE, Envoi::VERSE])
            ->orderBy('id')->get();

        // Versements bloqués par une fermeture de canal chez le fournisseur : on
        // repasse tout seul, car le canal rouvre sans prévenir et l'argent ne
        // doit pas attendre qu'un humain y pense.
        $bloques = Envoi::where('status', Envoi::A_REMBOURSER)
            ->whereNull('payout_token')
            ->whereNull('refunded_at')
            ->whereNotNull('next_retry_at')
            ->where('next_retry_at', '<=', now())
            ->orderBy('id')->get();

        if ($enCours->isEmpty() && $bloques->isEmpty()) {
            $this->info('Aucun envoi en cours.');

            return self::SUCCESS;
        }

        foreach ($enCours as $e) {
            $avant = $e->status;
            $quoi  = match ($e->status) {
                Envoi::VERSE      => $this->relireVersement($e, $paydunya, $essai),
                Envoi::EN_ATTENTE => $this->relireEncaissement($e, $paydunya, $envois, $essai),
                Envoi::PAYE       => $this->reprendreVersement($e, $envois, $essai),
                default           => 'inchange',
            };

            $faits[$quoi] = ($faits[$quoi] ?? 0) + 1;
            $this->line(sprintf('  %-14s %-12s -> %-12s %s',
                $e->reference, $avant, $quoi, $essai ? '(essai)' : ''));
        }

        foreach ($bloques as $e) {
            if ($essai) {
                $this->line(sprintf('  %-14s %-12s -> relance prévue %s (essai)',
                    $e->reference, $e->status, $e->next_retry_at));
                continue;
            }

            $e->increment('retries');
            $e->refresh();

            // Une heure d'essais suffit : au-delà, on cesse de poursuivre un
            // versement qui ne passe pas et on rend l'argent, sans attendre que
            // quelqu'un le demande.
            if (EnvoiArgent::doitRembourser($e)) {
                if (! $e->refund_wanted) {
                    $this->line(sprintf('  %-14s versement abandonné après %d min — remboursement automatique',
                        $e->reference, EnvoiArgent::DELAI_VERSEMENT_MIN));
                }
                $envois->rembourser($e);
            } else {
                $envois->verser($e);
            }
            $e->refresh();

            $faits[$e->status === Envoi::A_REMBOURSER ? 'a_rembourser' : 'verse']++;
            $this->line(sprintf('  %-14s %s n°%d -> %-12s %s',
                $e->reference, $e->refund_wanted ? 'remb.' : 'vers.', $e->retries, $e->status,
                $e->status === Envoi::A_REMBOURSER ? '('.\Illuminate\Support\Str::limit($e->motif, 60).')' : ''));
        }

        $this->newLine();
        $this->info(sprintf('%s : %d terminé(s), %d échoué(s), %d à rembourser, %d versement(s) relancé(s), %d inchangé(s).',
            $essai ? 'ESSAI' : 'Réconciliation',
            $faits['termine'], $faits['echoue'], $faits['a_rembourser'], $faits['verse'], $faits['inchange']));

        return self::SUCCESS;
    }

    /** Le décaissement a-t-il abouti chez l'opérateur ? */
    protected function relireVersement(Envoi $e, Paydunya $pd, bool $essai): string
    {
        if (! $e->payout_token) {
            return 'inchange';
        }

        $r  = $pd->disburseStatus($e->payout_token);
        $st = strtolower((string) ($r['status'] ?? ''));

        if ($st === 'success') {
            $essai || $e->update(['status' => Envoi::TERMINE]);

            return 'termine';
        }

        if (in_array($st, ['failed', 'declined', 'cancelled', 'canceled'], true)) {
            $motif = 'Décaissement finalement refusé par l’opérateur'
                .(($r['message'] ?? null) ? ' : '.$r['message'] : '.');
            if (! $essai) {
                $e->update(['status' => Envoi::A_REMBOURSER, 'motif' => $motif]);
                Log::error('Envoi '.$e->reference.' : '.$motif);
            }

            return 'a_rembourser';
        }

        return 'inchange';   // toujours en cours chez l'opérateur
    }

    /** L'encaissement a-t-il abouti, échoué, ou expiré sans réponse ? */
    protected function relireEncaissement(Envoi $e, Paydunya $pd, EnvoiArgent $envois, bool $essai): string
    {
        if (! $e->payin_token) {
            return 'inchange';
        }

        $r  = $pd->invoiceStatus('live', $e->payin_token);
        $st = strtolower((string) ($r['status'] ?? ''));

        if ($st === 'completed') {
            // surPaiement enchaîne de lui-même sur le versement, et sait ne le
            // faire qu'une fois.
            $essai || $envois->surPaiement($e->payin_token, 'completed');

            return $essai ? 'verse' : $e->fresh()->status;
        }

        if (in_array($st, ['cancelled', 'failed', 'abandoned'], true)) {
            $essai || $e->update([
                'status' => Envoi::ECHOUE,
                'motif'  => 'Encaissement '.$st.' — constaté à la réconciliation. Rien n’a été prélevé.',
            ]);

            return 'echoue';
        }

        // Toujours « pending » : on ne conclut qu'une fois la facture périmée.
        // PayDunya laisse 30 minutes ; on attend une heure pour être sûr.
        if ($e->created_at->lt(now()->subHour())) {
            $essai || $e->update([
                'status' => Envoi::ECHOUE,
                'motif'  => 'Paiement jamais validé, facture expirée. Rien n’a été prélevé.',
            ]);

            return 'echoue';
        }

        return 'inchange';
    }

    /**
     * Encaissé, mais le versement n'est jamais parti.
     *
     * Le cas le plus grave : nous avons l'argent. On rejoue le versement, dont
     * le verrou interne empêche de déplacer les fonds deux fois.
     */
    protected function reprendreVersement(Envoi $e, EnvoiArgent $envois, bool $essai): string
    {
        if ($essai) {
            return 'verse';
        }

        Log::warning('Envoi '.$e->reference.' : encaissé sans versement, reprise à la réconciliation.');
        $envois->verser($e);

        return $e->fresh()->status;
    }
}
