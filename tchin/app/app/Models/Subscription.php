<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $fillable = [
        'user_id', 'api_app_id', 'reference', 'external_ref', 'plan_name', 'description',
        'amount', 'interval', 'fees_on_customer', 'status',
        'customer_name', 'customer_email', 'customer_phone', 'country', 'method',
        'setup_fee', 'remind_email', 'grace_days',
        'activated_at', 'next_charge_at', 'last_charge_at', 'grace_until', 'reminded_at',
        'cancelled_at', 'cancel_reason', 'charges_count', 'failed_streak',
        'callback_url', 'return_url', 'env',
        // v2 (19 oct. 2026) : le moyen choisi dans la feuille de paiement.
        'moyen', 'payeur_id', 'source', 'crypto_devise', 'consent_at', 'skip_period',
    ];

    protected $casts = [
        'amount'           => 'integer',
        'setup_fee'        => 'integer',
        'fees_on_customer' => 'boolean',
        'remind_email'     => 'boolean',
        'charges_count'    => 'integer',
        'failed_streak'    => 'integer',
        'grace_days'       => 'integer',
        'activated_at'     => 'datetime',
        'next_charge_at'   => 'datetime',
        'last_charge_at'   => 'datetime',
        'grace_until'      => 'datetime',
        'reminded_at'      => 'datetime',
        'cancelled_at'     => 'datetime',
        'consent_at'       => 'datetime',
        'skip_period'      => 'integer',
    ];

    /** Libellés lisibles des périodicités. */
    public const INTERVALS = [
        'monthly'   => ['mois' => 1,  'label' => 'Tous les mois'],
        'quarterly' => ['mois' => 3,  'label' => 'Tous les 3 mois'],
        'biannual'  => ['mois' => 6,  'label' => 'Tous les 6 mois'],
        'yearly'    => ['mois' => 12, 'label' => 'Tous les ans'],
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function apiApp() { return $this->belongsTo(ApiApp::class); }
    public function charges() { return $this->hasMany(SubscriptionCharge::class); }
    public function payeur() { return $this->belongsTo(User::class, 'payeur_id'); }

    public function intervalMonths(): int
    {
        return self::INTERVALS[$this->interval]['mois'] ?? 1;
    }

    public function intervalLabel(): string
    {
        return self::INTERVALS[$this->interval]['label'] ?? $this->interval;
    }

    /** L'abonnement est-il encore vivant (facturable ou en rattrapage) ? */
    public function isLive(): bool
    {
        return in_array($this->status, ['active', 'past_due'], true);
    }

    /** Une tentative de prélèvement a-t-elle déjà eu lieu aujourd'hui ? */
    public function attemptedToday(): bool
    {
        return $this->charges()->whereDate('created_at', now()->toDateString())->exists();
    }

    /** Ce que le client paie à cette échéance (le 1er paiement porte les frais d'enregistrement). */
    public function amountForPeriod(int $periodNo): int
    {
        return (int) $this->amount + ($periodNo === 1 ? (int) $this->setup_fee : 0);
    }

    /** Vue publique — c'est ce que l'API et les webhooks renvoient. */
    public function toPublicArray(): array
    {
        return [
            'reference'      => $this->reference,
            'external_ref'   => $this->external_ref,
            'plan'           => $this->plan_name,
            'amount'         => (int) $this->amount,
            'interval'       => $this->interval,
            'interval_label' => $this->intervalLabel(),
            'status'         => $this->status,
            'currency'       => 'XOF',
            'customer'       => [
                'name'  => $this->customer_name,
                'email' => $this->customer_email,
                'phone' => $this->customer_phone,
            ],
            'method'         => ['country' => $this->country, 'operator' => $this->method],
            // v2 (19 oct. 2026) : le moyen choisi par le client dans la feuille de paiement.
            'payment_method' => $this->moyen,          // momo | tchin | crypto | lien (null : pas encore choisi)
            'tchin_source'   => $this->moyen === 'tchin' ? ($this->source ?: 'combine') : null,
            'crypto'         => $this->crypto_devise,
            'consent_at'     => optional($this->consent_at)->toIso8601String(),
            'charges_count'  => (int) $this->charges_count,
            'activated_at'   => optional($this->activated_at)->toIso8601String(),
            'next_charge_at' => optional($this->next_charge_at)->toIso8601String(),
            'grace_until'    => optional($this->grace_until)->toIso8601String(),
            'cancelled_at'   => optional($this->cancelled_at)->toIso8601String(),
            'mode'           => $this->env === 'sandbox' ? 'test' : 'live',
        ];
    }
}
