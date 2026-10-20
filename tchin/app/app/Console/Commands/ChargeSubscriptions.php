<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\Subscriptions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Prélève les abonnements arrivés à échéance, et relance ceux en retard
 * pendant leur délai de grâce.
 *
 * Le prélèvement n'est qu'un envoi : c'est le client qui valide sur son
 * téléphone. La suite (crédit du marchand, commission de parrainage,
 * notification) se joue quand PayDunya confirme.
 */
class ChargeSubscriptions extends Command
{
    protected $signature = 'subscriptions:charge {--limit=200}';

    protected $description = 'Prélève les abonnements dus et relance ceux en délai de grâce.';

    public function handle(): int
    {
        $bilan = ['dus' => 0, 'envoyes' => 0, 'refuses' => 0, 'expires' => 0];

        // 1) Échéances arrivées à terme
        $dus = Subscription::whereIn('status', ['active', 'past_due'])
            ->whereNotNull('next_charge_at')
            ->where('next_charge_at', '<=', now())
            ->orderBy('next_charge_at')
            ->limit((int) $this->option('limit'))
            ->get();

        foreach ($dus as $sub) {
            if ($sub->moyen) {
                continue; // v2 : App\Services\Echeances
            }
            // Une relance par jour au maximum pendant la grâce.
            if ($sub->status === 'past_due' && $sub->attemptedToday()) {
                continue;
            }

            // Délai de grâce dépassé : on arrête les frais.
            if ($sub->grace_until && now()->gt($sub->grace_until)) {
                $sub->forceFill(['status' => 'expired'])->save();
                Subscriptions::notify($sub, 'subscription.expired', null, 'Délai de paiement dépassé');
                $bilan['expires']++;
                continue;
            }

            $bilan['dus']++;
            $periode = $sub->charges_count + 1;
            $essai   = $sub->charges()->where('period_no', $periode)->count() + 1;

            try {
                $res = Subscriptions::charge($sub, $periode, $essai);
                $res['ok'] ? $bilan['envoyes']++ : $bilan['refuses']++;
            } catch (\Throwable $e) {
                $bilan['refuses']++;
                Log::error('subscriptions:charge — '.$e->getMessage(), ['sub' => $sub->reference]);
            }
        }

        $this->info(sprintf(
            '%d échéance(s) · %d demande(s) envoyée(s) · %d refus · %d expiré(s)',
            $bilan['dus'], $bilan['envoyes'], $bilan['refuses'], $bilan['expires'],
        ));

        return self::SUCCESS;
    }
}
