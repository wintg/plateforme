<?php

namespace App\Console\Commands;

use App\Mail\SubscriptionReminder;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Prévient le client quelques jours avant le prélèvement.
 *
 * Un débit qui tombe sans prévenir, c'est une réclamation. Le marchand choisit
 * d'activer ou non ce rappel à la souscription.
 */
class RemindSubscriptions extends Command
{
    protected $signature = 'subscriptions:remind {--days=3}';

    protected $description = 'Envoie au client le rappel avant échéance d’abonnement.';

    public function handle(): int
    {
        $jours = (int) $this->option('days');
        $cible = now()->addDays($jours);

        $abos = Subscription::where('status', 'active')->whereNull('moyen')
            ->where('remind_email', true)
            ->whereNotNull('customer_email')
            ->whereNotNull('next_charge_at')
            ->whereBetween('next_charge_at', [$cible->copy()->startOfDay(), $cible->copy()->endOfDay()])
            ->where(function ($q) use ($cible) {
                $q->whereNull('reminded_at')->orWhere('reminded_at', '<', $cible->copy()->subMonths(1));
            })
            ->get();

        $envoyes = 0;
        foreach ($abos as $sub) {
            try {
                Mail::to($sub->customer_email)->send(new SubscriptionReminder($sub, $jours));
                $sub->forceFill(['reminded_at' => now()])->save();
                $envoyes++;
            } catch (\Throwable $e) {
                Log::warning('subscriptions:remind — '.$e->getMessage(), ['sub' => $sub->reference]);
            }
        }

        foreach (Subscription::where('moyen', 'tchin')->whereNotNull('payeur_id')->where('status', 'active')->whereRaw('1 = 0') // v2 : Echeances
            ->whereBetween('next_charge_at', [now(), now()->addDays($jours)->endOfDay()])->get() as $sub) {
            $cle = 'demande_paiement_'.$sub->id.'_'.($sub->charges_count + 1);
            if ((int) $sub->skip_period === $sub->charges_count + 1 || ! \Illuminate\Support\Facades\Cache::add($cle, 1, now()->addDays(10))) {
                continue;
            }
            try {
                \App\Notifications\Avis::envoyer($sub->payeur, new \App\Notifications\Avis('abonnement', 'Demande de paiement',
                    number_format((int) $sub->amount, 0, ',', "\u{202F}").' F pour '.$sub->plan_name.', le '.$sub->next_charge_at->fuseau()->locale('fr')->translatedFormat('j F').'. Annulable jusqu’au jour J.',
                    (int) $sub->amount, '-', url('/prelevements')));
                $envoyes++;
            } catch (\Throwable $e) {
                Log::warning('subscriptions:remind (Tchin) — '.$e->getMessage(), ['sub' => $sub->reference]);
            }
        }

        $this->info("$envoyes rappel(s) envoyé(s) pour les échéances dans $jours jours.");

        return self::SUCCESS;
    }
}
