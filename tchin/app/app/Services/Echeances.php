<?php

namespace App\Services;

use App\Models\PaymentLink;
use App\Models\Subscription;
use App\Models\SubscriptionCharge;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\Avis;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Les échéances des abonnements v2 (19 oct. 2026, demandé), le moyen choisi par le client la 1re fois :
 *
 *  - 3 JOURS AVANT : le lien de l'échéance est créé et le client est prévenu. Sans compte Tchin : un e-mail
 *    avec le lien. Avec un compte (payeur Tchin, ou même e-mail / même numéro qu'un compte) : un avis sur son
 *    compte (et l'e-mail), il paie depuis Tchin › Prélèvements.
 *  - LE JOUR J, Mobile Money (réseaux à code secret seulement) : Tchin lance lui-même la demande sur son numéro ;
 *    pas validée : jusqu'à 3 fois ce jour-là (3 h d'écart), puis une fois par jour pendant 3 jours.
 *  - Compte Tchin et crypto : jamais prélevés tout seuls ; le client paie la demande (lien, ou Prélèvements).
 *  - 3 JOURS APRÈS l'échéance sans paiement : le lien ne marche plus, l'abonnement s'arrête chez le marchand
 *    (webhook subscription.expired).
 */
class Echeances
{
    public const JOURS_AVANT = 3;
    public const JOURS_APRES = 3;
    public const ESSAIS_JOUR_J = 3;
    public const ECART_HEURES = 3;

    public static function passer(): array
    {
        $n = ['preparees' => 0, 'poussees' => 0, 'expirees' => 0];
        $abos = Subscription::whereNotNull('moyen')->whereIn('status', ['active', 'past_due'])->whereNotNull('next_charge_at')
            ->where('next_charge_at', '<=', now()->addDays(self::JOURS_AVANT))->orderBy('next_charge_at')->limit(300)->get();
        foreach ($abos as $sub) {
            try {
                $periode = (int) $sub->charges_count + 1;
                $ligne = self::ligne($sub, $periode);
                if (! $ligne) {
                    self::prevenir($sub, Subscriptions::lienEcheance($sub, $periode));
                    $n['preparees']++;
                    continue;
                }
                if (now()->gt($sub->next_charge_at->copy()->addDays(self::JOURS_APRES))) {
                    self::expirer($sub, $ligne);
                    $n['expirees']++;
                    continue;
                }
                if (in_array($sub->moyen, ['momo', 'lien'], true) && now()->gte($sub->next_charge_at) && self::peutPousser($sub, $ligne)) {
                    self::pousser($sub, $ligne);
                    $n['poussees']++;
                }
            } catch (\Throwable $e) {
                Log::error('Échéances '.$sub->reference.' : '.$e->getMessage());
            }
        }

        return $n;
    }

    /** La ligne en attente de l'échéance en cours (créée 3 jours avant, avec son lien). */
    public static function ligne(Subscription $sub, int $periode): ?SubscriptionCharge
    {
        return SubscriptionCharge::where('subscription_id', $sub->id)->where('period_no', $periode)
            ->whereNotNull('payment_link_id')->where('status', 'pending')->latest('id')->first();
    }

    /** Le compte Tchin du client : le payeur, sinon un compte au même e-mail ou au même numéro. */
    public static function compteDe(Subscription $sub): ?User
    {
        if ($sub->payeur_id && ($u = User::find($sub->payeur_id))) {
            return $u;
        }
        if ($sub->customer_email && ($u = User::whereRaw('LOWER(email) = ?', [mb_strtolower($sub->customer_email)])->first())) {
            return $u;
        }
        $ch = substr(preg_replace('/\D+/', '', (string) $sub->customer_phone), -8);
        if (strlen($ch) === 8) {
            $t = User::whereRaw("REPLACE(REPLACE(REPLACE(COALESCE(phone, ''), ' ', ''), '-', ''), '+', '') LIKE ?", ['%'.$ch])->limit(2)->get();

            return $t->count() === 1 ? $t->first() : null;
        }

        return null;
    }

    /** 3 jours avant : l'e-mail (lien, ou « allez sur Tchin ») et l'avis sur le compte. */
    public static function prevenir(Subscription $sub, PaymentLink $lien): void
    {
        $compte = self::compteDe($sub);
        $date = $sub->next_charge_at->fuseau()->locale('fr')->translatedFormat('j F');
        $limite = $sub->next_charge_at->copy()->addDays(self::JOURS_APRES)->fuseau()->locale('fr')->translatedFormat('j F');
        $email = $sub->customer_email ?: $compte?->email;
        if ($email && $sub->env !== 'sandbox') {
            try {
                Mail::to($email)->send(new \App\Mail\EcheanceAbonnement($sub, $compte ? null : $lien->url(), $date, $limite));
            } catch (\Throwable $e) {
                Log::warning('Échéance (e-mail) '.$sub->reference.' : '.$e->getMessage());
            }
        }
        if ($compte) {
            try {
                $prix = number_format((int) $sub->amount, 0, ',', "\u{00A0}");
                Avis::envoyer($compte, new Avis('abonnement', 'Demande de paiement',
                    $prix.' F pour '.$sub->plan_name.', le '.$date.'. Payez-la dans Prélèvements (jusqu’au '.$limite.').',
                    (int) $sub->amount, '-', url('/prelevements')));
            } catch (\Throwable $e) {
                Log::warning('Échéance (avis) '.$sub->reference.' : '.$e->getMessage());
            }
        }
    }

    /** Mobile Money : 3 demandes le jour J (3 h d'écart), puis une par jour ; jamais deux en cours. */
    public static function peutPousser(Subscription $sub, SubscriptionCharge $ligne): bool
    {
        if (! $sub->customer_phone || ! $sub->country || ! $sub->method || ! Subscriptions::isChargeable($sub->country, $sub->method)) {
            return false;
        }
        $essais = Transaction::where('payment_link_id', $ligne->payment_link_id)->where('source', 'abonnement')->orderByDesc('id')->get(['status', 'created_at']);
        $dernier = $essais->first();
        if ($dernier && ($dernier->status === 'pending' && $dernier->created_at->gt(now()->subMinutes(20)))) {
            return false; // le client a encore la demande sur son téléphone
        }
        $jourJ = now()->isSameDay($sub->next_charge_at);
        $aujourdhui = $essais->filter(fn ($e) => $e->created_at->isToday())->count();
        if ($jourJ) {
            return $aujourdhui < self::ESSAIS_JOUR_J && (! $dernier || $dernier->created_at->lt(now()->subHours(self::ECART_HEURES)));
        }

        return $aujourdhui < 1;
    }

    /** La demande de paiement envoyée sur le téléphone du client (il valide avec son code secret). */
    public static function pousser(Subscription $sub, SubscriptionCharge $ligne): void
    {
        $paydunya = app(Paydunya::class);
        $devis = FeeSchedule::quotePayin((int) $sub->amount, $sub->country, $sub->user_id, (bool) $sub->fees_on_customer);
        $inv = $paydunya->createInvoice((int) $devis['charged'], $sub->plan_name.' - '.$sub->intervalLabel(),
            $sub->apiApp?->name ?: ($sub->user?->business_name ?: config('tchin.name', 'Tchin')),
            ['callback_url' => url('/api/paydunya/ipn')],
            ['kind' => 'subscription', 'subscription' => $sub->reference, 'period' => $ligne->period_no, 'user_id' => $sub->user_id], $sub->env);
        if (! ($inv['ok'] ?? false) || empty($inv['token'])) {
            Log::warning('Échéance '.$sub->reference.' : facture impossible ('.($inv['error'] ?? '?').')');

            return;
        }
        $res = $paydunya->charge($sub->env, $sub->method, [
            'name' => $sub->customer_name ?: 'Client', 'email' => $sub->customer_email ?: '', 'phone' => $sub->customer_phone,
            'otp' => '', 'token' => $inv['token'], 'country' => $sub->country,
        ]);
        OperatorStatus::record($sub->method, $res['ok'], $res['message'] ?? ($res['error'] ?? null));
        $tx = Payments::initiate([
            'user_id' => $sub->user_id, 'payment_link_id' => $ligne->payment_link_id, 'type' => 'payin', 'country' => $sub->country,
            'method' => $sub->method, 'amount' => (int) $devis['charged'], 'fee' => (int) $devis['fee'], 'net' => (int) $devis['net'],
            'name' => $sub->customer_name, 'email' => $sub->customer_email, 'phone' => $sub->customer_phone, 'token' => $inv['token'], 'env' => $sub->env,
        ], $res['ok'] ? 'pending' : 'failed');
        Transaction::whereKey($tx->id)->update(['source' => 'abonnement']);
        \App\Support\Sceau::sceller($tx->id);
        if ($sub->status === 'active') {
            $sub->forceFill(['status' => 'past_due', 'grace_until' => $sub->next_charge_at->copy()->addDays(self::JOURS_APRES)])->save();
        }
    }

    /** 3 jours après sans paiement : le lien ne marche plus, l'abonnement s'arrête. */
    public static function expirer(Subscription $sub, SubscriptionCharge $ligne): void
    {
        $ligne->update(['status' => 'failed', 'error' => 'Échéance non payée à temps', 'charged_at' => now()]);
        PaymentLink::whereKey($ligne->payment_link_id)->update(['active' => false]);
        $sub->forceFill(['status' => 'expired', 'grace_until' => now(), 'failed_streak' => (int) $sub->failed_streak + 1])->save();
        Subscriptions::notify($sub, 'subscription.expired', $ligne, 'Échéance non payée à temps');
    }

    /** Le client annule CETTE échéance (Prélèvements) : rien n'est demandé, on passe à la suivante. */
    public static function sauter(Subscription $sub): void
    {
        $periode = (int) $sub->charges_count + 1;
        $ligne = self::ligne($sub, $periode);
        if ($ligne) {
            $ligne->update(['status' => 'skipped', 'error' => 'Échéance annulée par le client', 'charged_at' => now()]);
            PaymentLink::whereKey($ligne->payment_link_id)->update(['active' => false]);
        } else {
            SubscriptionCharge::create(['subscription_id' => $sub->id, 'period_no' => $periode, 'attempt_no' => 1, 'status' => 'skipped',
                'amount' => (int) $sub->amount, 'setup_fee' => 0, 'scheduled_for' => $sub->next_charge_at ?? now(), 'charged_at' => now(),
                'error' => 'Échéance annulée par le client']);
        }
        $sub->forceFill(['skip_period' => null, 'charges_count' => $periode, 'status' => 'active', 'grace_until' => null,
            'next_charge_at' => ($sub->next_charge_at ?: now())->copy()->addMonthsNoOverflow($sub->intervalMonths())])->save();
        Subscriptions::notify($sub, 'subscription.payment_skipped', null, 'Échéance annulée par le client');
    }
}
