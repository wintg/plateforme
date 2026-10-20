<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Le paiement d'une commande en crypto (App\Services\PaiementsCrypto). */
class PaiementCrypto extends Model
{
    protected $table = 'paiements_crypto';

    protected $fillable = [
        'jeton', 'payment_link_id', 'user_id', 'devise', 'adresse', 'montant_xof', 'montant', 'taux_frais', 'frais', 'credite',
        'frais_client', 'cours', 'env', 'statut', 'txid', 'expediteur', 'transaction_id', 'expire_at', 'paye_at',
    ];

    protected $casts = [
        'montant' => 'decimal:6', 'taux_frais' => 'decimal:4', 'frais' => 'decimal:6', 'credite' => 'decimal:6', 'cours' => 'decimal:6',
        'montant_xof' => 'integer', 'frais_client' => 'boolean', 'expire_at' => 'datetime', 'paye_at' => 'datetime',
    ];

    public function lien()
    {
        return $this->belongsTo(PaymentLink::class, 'payment_link_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sandbox(): bool
    {
        return $this->env !== 'live';
    }
}
