<?php

namespace App\Services;

use App\Models\ApiApp;
use App\Models\Subscription;
use App\Models\SubscriptionCharge;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Abonnements récurrents en mobile money.
 *
 * Il n'existe pas de « jeton de carte » ici : le moyen enregistré, c'est le
 * triplet (pays, opérateur, numéro). Le premier paiement — majoré des frais
 * d'enregistrement — sert à prouver que ce triplet répond vraiment.
 *
 * Contrainte forte : seuls les opérateurs à confirmation par téléphone (flux
 * « push ») peuvent être débités sans le client devant l'écran. Ceux qui
 * exigent un code composé (Orange CI/Burkina) ou un passage sur une autre
 * application (Wave) sont refusés à la souscription — sinon chaque échéance
 * échouerait silencieusement.
 */
class Subscriptions
{
    /** Frais d'enregistrement ajoutés au tout premier paiement. */
    public static function setupFee(): int
    {
        return (int) config('tchin.subscription_setup_fee', 10);
    }

    /** Opérateurs d'un pays réellement débitables sans le client (flux « push »). */
    public static function chargeableMethods(string $country): array
    {
        return collect(config('operators.methods.'.strtoupper($country), []))
            ->where('active', true)
            ->filter(fn ($m) => ($m['flow'] ?? 'push') === 'push')
            ->pluck('code')->values()->all();
    }

    public static function isChargeable(string $country, string $method): bool
    {
        return in_array($method, self::chargeableMethods($country), true);
    }

    /* ===================== CRÉATION ===================== */

    public static function create(ApiApp $app, array $d): Subscription
    {
        do {
            $ref = 'sub_'.Str::lower(Str::random(20));
        } while (Subscription::where('reference', $ref)->exists());

        return Subscription::create([
            'user_id'          => $app->user_id,
            'api_app_id'       => $app->id,
            'reference'        => $ref,
            'external_ref'     => $d['external_ref'] ?? null,
            'plan_name'        => $d['plan_name'],
            'description'      => $d['description'] ?? null,
            'amount'           => (int) $d['amount'],
            'interval'         => $d['interval'],
            'fees_on_customer' => (bool) ($d['fees_on_customer'] ?? $app->fees_on_customer),
            'status'           => 'pending',
            'customer_name'    => $d['customer_name'] ?? null,
            'customer_email'   => $d['customer_email'] ?? null,
            'customer_phone'   => $d['customer_phone'],
            'country'          => strtoupper($d['country']),
            'method'           => $d['method'],
            'setup_fee'        => self::setupFee(),
            'remind_email'     => (bool) ($d['remind_email'] ?? true),
            'grace_days'       => (int) ($d['grace_days'] ?? 3),
            'callback_url'     => $d['callback_url'] ?? $app->webhook_url,
            'return_url'       => $d['return_url'] ?? null,
            'env'              => ($d['env'] ?? 'live') === 'sandbox' ? 'sandbox' : 'live',
        ]);
    }

    /* ===================== V2 : LA FEUILLE DE PAIEMENT (19 oct. 2026) =====================
       Le marchand crée l'abonnement sans les coordonnées du client ; le client ouvre la feuille
       (TchinPay.open({ token })), donne son accord et choisit : Mobile Money, compte Tchin ou crypto.
       Chaque échéance payée par la feuille ou par lien a son lien de paiement (payment_links.subscription_id). */

    public static function creerV2(ApiApp $app, array $d): array
    {
        $d['fees_on_customer'] = (bool) $app->fees_on_customer; // 19 oct. 2026 : le réglage de l'application fait foi
        $sub = self::create($app, $d + ['customer_phone' => null, 'country' => null, 'method' => null]);
        $sub->forceFill(['setup_fee' => 0])->save();

        return [$sub, self::lienEcheance($sub, 1)];
    }

    /** Le lien de paiement d'une échéance (et sa ligne « en attente »). */
    public static function lienEcheance(Subscription $sub, int $periodNo, int $attemptNo = 1): \App\Models\PaymentLink
    {
        do {
            $token = Str::lower(Str::random(14));
        } while (\App\Models\PaymentLink::where('token', $token)->exists());
        $app = $sub->apiApp;
        $moyens = $periodNo > 1 && $sub->moyen === 'crypto' ? 'crypto' : ($app ? $app->moyensPaiement() : 'momo');
        $l = new \App\Models\PaymentLink();
        $l->forceFill([
            'user_id' => $sub->user_id, 'api_app_id' => $sub->api_app_id, 'token' => $token, 'kind' => 'abonnement',
            'title' => $sub->plan_name, 'description' => $sub->intervalLabel(), 'amount' => (int) $sub->amount, 'is_fixed' => true,
            'fees_on_customer' => (bool) $sub->fees_on_customer, 'env' => $sub->env === 'sandbox' ? 'sandbox' : 'live', 'active' => true,
            'payment_methods' => $moyens, 'subscription_id' => $sub->id, 'return_url' => $sub->return_url,
        ])->save();
        SubscriptionCharge::create([
            'subscription_id' => $sub->id, 'payment_link_id' => $l->id, 'period_no' => $periodNo, 'attempt_no' => $attemptNo,
            'status' => 'pending', 'amount' => (int) $sub->amount, 'setup_fee' => 0, 'scheduled_for' => $sub->next_charge_at ?? now(),
        ]);

        return $l;
    }

    /** Après le 1er paiement : le moyen à prélever ensuite (ce que le client a choisi). */
    protected static function retenirMoyen(Subscription $sub, Transaction $tx): void
    {
        $f = ['consent_at' => $sub->consent_at ?: now(), 'customer_email' => $sub->customer_email ?: $tx->customer_email,
            'customer_name' => $sub->customer_name ?: $tx->customer_name];
        if ($tx->method === 'tchin') {
            $f['moyen'] = 'tchin';
        } elseif ($tx->crypto_devise) {
            $f += ['moyen' => 'crypto', 'crypto_devise' => $tx->crypto_devise];
        } else {
            $f += ['country' => $tx->country, 'method' => $tx->method, 'customer_phone' => $tx->customer_phone,
                // Un réseau qui exige le client (code, application) : l'échéance part par lien.
                'moyen' => $tx->country && $tx->method && self::isChargeable($tx->country, $tx->method) ? 'momo' : 'lien'];
        }
        $sub->forceFill($f)->save();
    }

    /** Une échéance payée : l'abonnement avance (activé au 1er paiement). */
    public static function marquerPaye(Subscription $sub, SubscriptionCharge $ligne): void
    {
        DB::transaction(function () use ($sub, $ligne) {
            $ligne->update(['status' => 'completed', 'charged_at' => now()]);
            $premier = $ligne->period_no === 1;
            $sub->forceFill([
                'status'         => 'active',
                'activated_at'   => $sub->activated_at ?: now(),
                'last_charge_at' => now(),
                'next_charge_at' => ($premier ? now() : ($sub->next_charge_at ?: now()))->copy()->addMonthsNoOverflow($sub->intervalMonths()),
                'grace_until'    => null,
                'reminded_at'    => null,
                'failed_streak'  => 0,
                'charges_count'  => $sub->charges_count + 1,
            ])->save();
            self::notify($sub, $premier ? 'subscription.activated' : 'subscription.charged', $ligne);
        });
    }

    /** Compte Tchin : prélevé tout seul, sur le solde choisi (combiné, CFA ou crypto). */
    protected static function chargeTchin(Subscription $sub, int $periodNo, int $attemptNo): array
    {
        $ligne = SubscriptionCharge::create([
            'subscription_id' => $sub->id, 'period_no' => $periodNo, 'attempt_no' => $attemptNo, 'status' => 'pending',
            'amount' => (int) $sub->amount, 'setup_fee' => 0, 'scheduled_for' => $sub->next_charge_at ?? now(),
        ]);
        $payeur = $sub->payeur;
        if (! $payeur) {
            return self::echec($sub, $ligne, 'Compte Tchin introuvable.');
        }
        try {
            PaiementsTchin::prelever($sub, $payeur, $ligne);
        } catch (\DomainException $e) {
            try {
                \App\Notifications\Avis::envoyer($payeur, new \App\Notifications\Avis('abonnement', 'Prélèvement refusé',
                    $e->getMessage().' ('.number_format((int) $sub->amount, 0, ',', "\u{202F}").' F, '.$sub->plan_name.'). Nouvel essai demain.',
                    null, '', url('/prelevements')));
            } catch (\Throwable $t) {
                Log::warning('Avis prélèvement : '.$t->getMessage());
            }

            return self::echec($sub, $ligne, $e->getMessage());
        }

        return ['ok' => true, 'message' => null];
    }

    /** Crypto (ou réseau sans prélèvement) : le lien de l'échéance, par e-mail ; une fois par jour au plus. */
    protected static function chargeParLien(Subscription $sub, int $periodNo, int $attemptNo): array
    {
        $ligne = SubscriptionCharge::where('subscription_id', $sub->id)->where('period_no', $periodNo)->where('status', 'pending')->whereNotNull('payment_link_id')->latest('id')->first();
        if ($ligne && $ligne->created_at->gt(now()->subDay())) {
            return ['ok' => true, 'message' => null];
        }
        $lien = $ligne ? \App\Models\PaymentLink::find($ligne->payment_link_id) : self::lienEcheance($sub, $periodNo, $attemptNo);
        if ($ligne) {
            $ligne->touch();
        }
        $limite = $sub->grace_until ?: ($sub->next_charge_at ?: now())->copy()->addDays(max(3, (int) $sub->grace_days));
        $sub->forceFill(['grace_until' => $limite])->save();
        if ($sub->customer_email && $lien) {
            try {
                \Illuminate\Support\Facades\Mail::to($sub->customer_email)->send(new \App\Mail\EcheanceAbonnement($sub, $lien->url(), $limite->fuseau()->locale('fr')->translatedFormat('j F'), $limite->fuseau()->locale('fr')->translatedFormat('j F')));
            } catch (\Throwable $e) {
                Log::warning('Échéance abonnement (e-mail) : '.$e->getMessage(), ['sub' => $sub->reference]);
            }
        }

        return ['ok' => true, 'message' => null];
    }

    /** Le client Tchin a annulé CETTE échéance (« Demandes de paiement ») : rien n'est prélevé, on passe à la suivante. */
    protected static function sauter(Subscription $sub, int $periodNo): array
    {
        SubscriptionCharge::create([
            'subscription_id' => $sub->id, 'period_no' => $periodNo, 'attempt_no' => 1, 'status' => 'skipped',
            'amount' => (int) $sub->amount, 'setup_fee' => 0, 'scheduled_for' => $sub->next_charge_at ?? now(), 'charged_at' => now(),
            'error' => 'Échéance annulée par le client',
        ]);
        $sub->forceFill([
            'skip_period' => null, 'charges_count' => $sub->charges_count + 1,
            'next_charge_at' => ($sub->next_charge_at ?: now())->copy()->addMonthsNoOverflow($sub->intervalMonths()),
        ])->save();
        self::notify($sub, 'subscription.payment_skipped', null, 'Échéance annulée par le client');

        return ['ok' => true, 'message' => null];
    }

    /* ===================== PRÉLÈVEMENT ===================== */

    /**
     * Lance le prélèvement d'une période. Renvoie ['ok' => bool, 'message' => ?string].
     * Le crédit du marchand, la commission de parrainage et la notification se font
     * plus tard, quand PayDunya confirme — exactement comme un encaissement normal.
     */
    public static function charge(Subscription $sub, int $periodNo, int $attemptNo = 1): array
    {
        // v2 (19 oct. 2026) : selon le moyen choisi par le client.
        if ($sub->skip_period && (int) $sub->skip_period === $periodNo) {
            return self::sauter($sub, $periodNo);
        }
        if ($sub->moyen === 'tchin') {
            return self::chargeTchin($sub, $periodNo, $attemptNo);
        }
        if (in_array($sub->moyen, ['crypto', 'lien'], true)) {
            return self::chargeParLien($sub, $periodNo, $attemptNo);
        }
        if (! $sub->method || ! $sub->customer_phone) {
            return ['ok' => false, 'message' => 'Aucun moyen de paiement choisi.'];
        }
        $paydunya = app(Paydunya::class);

        $montant = $sub->amountForPeriod($periodNo);
        $frais   = $periodNo === 1 ? (int) $sub->setup_fee : 0;

        // Frais Tchin : mêmes règles qu'un encaissement classique (transactions
        // offertes au filleul comprises). Les frais d'enregistrement s'ajoutent
        // au montant payé par le client et reviennent à Tchin.
        $devis = FeeSchedule::quotePayin((int) $sub->amount, $sub->country, $sub->user_id, (bool) $sub->fees_on_customer);
        $aPayer = (int) $devis['charged'] + $frais;

        $ligne = SubscriptionCharge::create([
            'subscription_id' => $sub->id,
            'period_no'       => $periodNo,
            'attempt_no'      => $attemptNo,
            'status'          => 'pending',
            'amount'          => $aPayer,
            'setup_fee'       => $frais,
            'scheduled_for'   => $sub->next_charge_at ?? now(),
        ]);

        $boutique = $sub->user?->business_name ?: config('tchin.name', 'Tchin');

        $inv = $paydunya->createInvoice(
            $aPayer,
            $sub->plan_name.' — '.$sub->intervalLabel(),
            $boutique,
            ['callback_url' => url('/api/paydunya/ipn')],
            ['kind' => 'subscription', 'subscription' => $sub->reference, 'period' => $periodNo, 'user_id' => $sub->user_id],
            $sub->env,
        );

        if (! ($inv['ok'] ?? false) || empty($inv['token'])) {
            return self::echec($sub, $ligne, $inv['error'] ?? 'Facture indisponible.');
        }

        $res = $paydunya->charge($sub->env, $sub->method, [
            'name'    => $sub->customer_name ?: 'Client',
            'email'   => $sub->customer_email ?: '',
            'phone'   => $sub->customer_phone,
            'otp'     => '',
            'token'   => $inv['token'],
            'country' => $sub->country,
        ]);

        OperatorStatus::record($sub->method, $res['ok'], $res['message'] ?? ($res['error'] ?? null));

        $tx = Payments::initiate([
            'user_id' => $sub->user_id,
            'type'    => 'payin',
            'country' => $sub->country,
            'method'  => $sub->method,
            'amount'  => $aPayer,
            'fee'     => (int) $devis['fee'] + $frais,
            'net'     => (int) $devis['net'],
            'name'    => $sub->customer_name,
            'email'   => $sub->customer_email,
            'phone'   => $sub->customer_phone,
            'token'   => $inv['token'],
            'env'     => $sub->env,
        ], $res['ok'] ? 'pending' : 'failed');

        $ligne->update(['transaction_id' => $tx?->id]);

        if (! $res['ok']) {
            return self::echec($sub, $ligne, $res['message'] ?? $res['error'] ?? 'Prélèvement refusé.');
        }

        return ['ok' => true, 'message' => null];
    }

    public static function echec(Subscription $sub, SubscriptionCharge $ligne, string $raison): array
    {
        $ligne->update(['status' => 'failed', 'error' => Str::limit($raison, 190), 'charged_at' => now()]);
        self::onFailed($sub, $raison);

        return ['ok' => false, 'message' => $raison];
    }

    /* ===================== RÉSOLUTION D'UNE ÉCHÉANCE ===================== */

    /**
     * Appelé quand la transaction d'un prélèvement se résout (IPN ou rattrapage).
     * Fait avancer l'abonnement. Idempotent : rejouer ne double rien.
     */
    public static function settle(Transaction $tx, string $status): void
    {
        try {
            $ligne = SubscriptionCharge::where('transaction_id', $tx->id)->first();
            // v2 : l'échéance payée par son lien (feuille de paiement, crypto, e-mail).
            if (! $ligne && $tx->payment_link_id) {
                $ligne = SubscriptionCharge::where('payment_link_id', $tx->payment_link_id)->where('status', 'pending')->latest('id')->first();
                if ($ligne) {
                    $ligne->update(['transaction_id' => $tx->id]);
                }
            }
            if (! $ligne || $ligne->status !== 'pending') {
                return;
            }
            $sub = $ligne->subscription;
            if (! $sub) {
                return;
            }

            if ($status === 'completed' && $ligne->payment_link_id) {
                if (! $sub->moyen) {
                    self::retenirMoyen($sub, $tx);
                }
                self::marquerPaye($sub->fresh(), $ligne);

                return;
            }
            // Un essai raté sur le lien d'une échéance : le client peut réessayer sur le même lien.
            if ($ligne->payment_link_id) {
                if ($status === 'pending') {
                    return;
                }
                $ligne->update(['transaction_id' => null]);
                if ($sub->status === 'pending') {
                    self::notify($sub, 'subscription.activation_failed', null, 'Paiement '.$status);
                }

                return;
            }

            if ($status === 'completed') {
                DB::transaction(function () use ($sub, $ligne) {
                    $ligne->update(['status' => 'completed', 'charged_at' => now()]);
                    $premier = $ligne->period_no === 1;

                    $sub->forceFill([
                        'status'         => 'active',
                        'activated_at'   => $sub->activated_at ?: now(),
                        'last_charge_at' => now(),
                        'next_charge_at' => ($sub->next_charge_at ?: now())->copy()->addMonthsNoOverflow($sub->intervalMonths()),
                        'grace_until'    => null,
                        'reminded_at'    => null,
                        'failed_streak'  => 0,
                        'charges_count'  => $sub->charges_count + 1,
                    ])->save();

                    self::notify($sub, $premier ? 'subscription.activated' : 'subscription.charged', $ligne);
                });

                return;
            }

            $ligne->update(['status' => 'failed', 'charged_at' => now(), 'error' => 'Paiement '.$status]);
            self::onFailed($sub, 'Paiement '.$status);
        } catch (\Throwable $e) {
            // Un abonnement ne doit jamais faire échouer l'encaissement lui-même.
            Log::error('Abonnement — résolution impossible : '.$e->getMessage(), ['tx' => $tx->id]);
        }
    }

    /** Échec d'une échéance : on ouvre le délai de grâce, puis on expire. */
    protected static function onFailed(Subscription $sub, string $raison): void
    {
        $sub->refresh();

        // Le tout premier paiement n'a jamais abouti : rien à prolonger.
        if ($sub->status === 'pending') {
            self::notify($sub, 'subscription.activation_failed', null, $raison);

            return;
        }

        $echeance = $sub->next_charge_at ?: now();
        $limite   = $sub->grace_until ?: $echeance->copy()->addDays($sub->grace_days);

        if (now()->gt($limite)) {
            $sub->forceFill(['status' => 'expired', 'grace_until' => $limite, 'failed_streak' => $sub->failed_streak + 1])->save();
            self::notify($sub, 'subscription.expired', null, $raison);

            return;
        }

        $sub->forceFill([
            'status'        => 'past_due',
            'grace_until'   => $limite,
            'failed_streak' => $sub->failed_streak + 1,
        ])->save();

        self::notify($sub, 'subscription.payment_failed', null, $raison);
    }

    /* ===================== RÉSILIATION ===================== */

    /** Sans remboursement : la période déjà payée reste due au client. */
    public static function cancel(Subscription $sub, string $raison = 'Résilié par le marchand'): void
    {
        if (in_array($sub->status, ['cancelled', 'expired'], true)) {
            return;
        }
        // Ses liens d'échéance ne marchent plus (19 oct. 2026).
        \App\Models\PaymentLink::where('subscription_id', $sub->id)->where('active', true)
            ->whereNotIn('id', SubscriptionCharge::where('subscription_id', $sub->id)->where('status', 'completed')->whereNotNull('payment_link_id')->pluck('payment_link_id'))
            ->update(['active' => false]);
        SubscriptionCharge::where('subscription_id', $sub->id)->where('status', 'pending')->whereNotNull('payment_link_id')
            ->update(['status' => 'failed', 'error' => 'Abonnement résilié']);
        $sub->forceFill([
            'status'         => 'cancelled',
            'cancelled_at'   => now(),
            'cancel_reason'  => Str::limit($raison, 150),
            'next_charge_at' => null,
            'grace_until'    => null,
        ])->save();

        self::notify($sub, 'subscription.cancelled', null, $raison);
    }

    /* ===================== NOTIFICATION DU MARCHAND ===================== */

    public static function notify(Subscription $sub, string $event, ?SubscriptionCharge $ligne = null, ?string $raison = null): void
    {
        if (! $sub->callback_url) {
            return;
        }

        $secret = (string) (optional($sub->apiApp)->secret_key ?? '');
        $montant = $ligne ? (int) $ligne->amount : (int) $sub->amount;

        Payments::notify($sub->callback_url, [
            'event'         => $event,
            'response_code' => in_array($event, ['subscription.activated', 'subscription.charged'], true) ? '00' : '1001',
            'response_text' => $event,
            'reference'     => $sub->reference,
            'token'         => $ligne?->transaction?->provider_token ?? $sub->reference,
            'status'        => $sub->status,
            'fail_reason'   => $raison ?: '',
            'amount'        => $montant,
            'fee'           => $ligne ? (int) $ligne->setup_fee : 0,
            'net'           => $montant,
            'currency'      => 'XOF',
            'mode'          => $sub->env === 'sandbox' ? 'test' : 'live',
            'subscription'  => $sub->toPublicArray(),
        ], $secret);
    }
}
