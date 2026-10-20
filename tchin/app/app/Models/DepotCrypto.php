<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un dépôt en TRON : son adresse à usage unique et ce qu'il y est arrivé (App\Services\DepotsCrypto). */
class DepotCrypto extends Model
{
    protected $table = 'depots_crypto';

    protected $fillable = [
        'jeton', 'user_id', 'devise', 'adresse', 'cle', 'montant', 'taux_frais', 'frais', 'total',
        'recu', 'credite', 'rapatrie', 'statut', 'txid', 'expediteur', 'rapatrie_txid', 'rapatrie_at', 'recu_at', 'definitif_at', 'expire_at',
    ];

    /** La clé privée ne sort jamais : ni en JSON, ni dans un tableau. */
    protected $hidden = ['cle'];

    protected $casts = [
        'montant' => 'decimal:6', 'taux_frais' => 'decimal:4', 'frais' => 'decimal:6', 'total' => 'decimal:6',
        'recu' => 'decimal:6', 'credite' => 'decimal:6', 'rapatrie' => 'decimal:6',
        'rapatrie_at' => 'datetime', 'recu_at' => 'datetime', 'definitif_at' => 'datetime', 'expire_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getRouteKeyName(): string
    {
        return 'jeton';
    }
}
