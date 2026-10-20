<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\Paydunya;
use App\Services\Payments;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Rattrapage des encaissements restés « en attente ».
 *
 * L'IPN de PayDunya peut se perdre : réseau coupé, notre serveur momentanément
 * indisponible, opérateur lent. Sans rattrapage, un paiement réellement encaissé
 * resterait « pending » pour toujours — le marchand ne serait jamais crédité et
 * son serveur jamais prévenu.
 *
 * Toutes les 5 minutes, on va donc lire le statut réel chez PayDunya et on
 * finalise par le MÊME chemin que l'IPN (Payments::confirm), qui crédite le
 * solde, verse la commission de parrainage et renotifie le marchand.
 */
class ReconcilePayins extends Command
{
    protected $signature = 'payins:reconcile
                            {--minutes=10080 : ancienneté maximale examinée (défaut 7 jours)}
                            {--limit=200 : nombre de transactions par passage}
                            {--abandon=120 : minutes avant de clore un panier jamais payé}
                            {--echouees=180 : minutes pendant lesquelles un paiement déclaré échoué est revérifié}';

    protected $description = 'Vérifie chez PayDunya le statut réel des encaissements en attente et les finalise.';

    /** Types d'encaissement : paiement client, encaissement API, recharge de solde. */
    protected const TYPES = ['payment', 'payin', 'deposit'];

    public function handle(Paydunya $paydunya): int
    {
        $depuis = now()->subMinutes((int) $this->option('minutes'));

        $base = fn () => Transaction::query()
            ->whereIn('type', self::TYPES)
            ->whereNotNull('provider_token')
            ->where('created_at', '>=', $depuis)
            ->orderBy('id')
            ->limit((int) $this->option('limit'));

        $pending = $base()->where('status', 'pending')->get();

        /*
         * On repasse aussi sur les paiements DÉCLARÉS ÉCHOUÉS tout récemment.
         *
         * Quand le fournisseur ne répond pas, la demande a pu arriver jusqu'au
         * client : s'il paie ensuite, seule cette relecture nous l'apprend. Un
         * paiement encaissé qu'on croit échoué, c'est de l'argent que le
         * marchand ne verra jamais. On ne remonte donc QUE vers « réussi » ;
         * jamais l'inverse.
         */
        $echouees = $base()->where('status', 'failed')
            ->where('created_at', '>=', now()->subMinutes((int) $this->option('echouees')))
            ->get();

        $bilan = ['examines' => 0, 'completes' => 0, 'echoues' => 0, 'annules' => 0, 'attente' => 0, 'erreurs' => 0, 'recuperes' => 0];

        foreach ($pending->concat($echouees) as $tx) {
            $etaitEchouee = $tx->status === 'failed';
            $bilan['examines']++;

            try {
                $res = $paydunya->invoiceStatus($tx->env ?: 'live', $tx->provider_token);
            } catch (\Throwable $e) {
                $bilan['erreurs']++;
                Log::warning('payins:reconcile — '.$e->getMessage(), ['tx' => $tx->id]);
                continue;
            }

            if (! ($res['ok'] ?? false)) {
                $bilan['erreurs']++;
                continue;
            }

            $statut = $res['status'];

            if ($statut === 'pending') {
                $bilan['attente']++;
                continue;
            }

            // Un échec ne se rouvre que sur une réussite avérée.
            if ($etaitEchouee && $statut !== 'completed') {
                continue;
            }

            // Panier jamais payé : on laisse sa chance au client pendant un moment,
            // puis on clôt. Aucun argent n'a bougé, la clôture ne peut rien perdre.
            if ($statut === 'abandoned') {
                if ($tx->created_at->gt(now()->subMinutes((int) $this->option('abandon')))) {
                    $bilan['attente']++;
                    continue;
                }
                $statut = 'cancelled';
            }

            // Même chemin que l'IPN : idempotent, crédite une seule fois.
            try {
                Payments::confirm($tx->provider_token, $statut, [
                    'name'  => $res['customer']['name']  ?? null,
                    'email' => $res['customer']['email'] ?? null,
                    'phone' => $res['customer']['phone'] ?? null,
                ]);
            } catch (\Throwable $e) {
                $bilan['erreurs']++;
                Log::error('payins:reconcile — finalisation impossible: '.$e->getMessage(), ['tx' => $tx->id]);
                continue;
            }

            $bilan[match (true) {
                $etaitEchouee        => 'recuperes',
                $statut === 'completed' => 'completes',
                $statut === 'cancelled' => 'annules',
                default              => 'echoues',
            }]++;
        }

        $this->info(sprintf(
            '%d examinée(s) · %d confirmée(s) · %d rattrapée(s) après un échec · %d échouée(s) · %d annulée(s) · %d encore en attente · %d erreur(s)',
            $bilan['examines'], $bilan['completes'], $bilan['recuperes'], $bilan['echoues'], $bilan['annules'], $bilan['attente'], $bilan['erreurs'],
        ));

        return self::SUCCESS;
    }
}
