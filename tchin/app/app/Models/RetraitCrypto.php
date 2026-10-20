<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un retrait crypto : TRX (App\Services\RetraitsCrypto), USDT, BNB, SOL (App\Services\RetraitsChaines). */
class RetraitCrypto extends Model
{
    protected $table = 'retraits_crypto';

    protected $fillable = [
        'jeton', 'user_id', 'transaction_id', 'cle', 'devise', 'adresse', 'montant', 'taux_frais', 'frais',
        'activation', 'envoye', 'statut', 'txid', 'expire_tx_at', 'frais_reseau', 'tentatives', 'erreur',
        'envoye_at', 'confirme_at', 'lot_id', 'ordre', 'depuis', 'nonce', 'hauteur_max', 'brut',
        // GRAM (17 oct. 2026) : le commentaire du virement (exigé par les plateformes).
        'memo',
    ];

    /** La transaction signée ne sort jamais en JSON. */
    protected $hidden = ['brut'];

    protected $casts = [
        'montant' => 'decimal:6', 'taux_frais' => 'decimal:5', 'frais' => 'decimal:6', 'activation' => 'decimal:6',
        'envoye' => 'decimal:6', 'frais_reseau' => 'decimal:6',
        'expire_tx_at' => 'datetime', 'envoye_at' => 'datetime', 'confirme_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
