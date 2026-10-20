<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'user_id', 'payment_link_id', 'api_app_id', 'type', 'country', 'method', 'method_name',
        'amount', 'fee', 'net', 'customer_name', 'customer_email', 'customer_phone',
        'status', 'env', 'provider_token', 'credited', 'source', 'callback_url',
        // Un dépôt en TRON : son montant en TRX (amount, fee et net restent en FCFA).
        'crypto_montant', 'crypto_devise',
        // Une recharge payée depuis un autre pays : le solde rechargé, les frais de
        // transfert annoncés, et quand le transfert a eu lieu (RechargesCroisees).
        'destination', 'frais_transfert', 'transfere_at',
    ];

    /** Chaque enregistrement (re)scelle la ligne : App\Support\Sceau. */
    protected static function booted(): void
    {
        static::saved(fn (Transaction $tx) => \App\Support\Sceau::sceller($tx->id));
    }

    protected $casts = [
        'amount' => 'integer',
        'fee'    => 'integer',
        'net'    => 'integer',
        'transfere_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paymentLink()
    {
        return $this->belongsTo(PaymentLink::class);
    }

    /** L'application API à l'origine du mouvement, quand il vient de l'API. */
    public function apiApp()
    {
        return $this->belongsTo(ApiApp::class);
    }
}
