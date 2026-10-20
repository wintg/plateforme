<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** L'adresse TRON fixe d'un client, où arrivent tous ses dépôts (App\Services\DepotsCrypto). */
class AdresseCrypto extends Model
{
    protected $table = 'adresses_crypto';

    protected $fillable = [
        'user_id', 'reseau', 'adresse', 'cle', 'activee_at', 'a_rapatrier', 'a_rapatrier_depuis',
        'rapatrie', 'rapatrie_txid', 'rapatrie_at', 'verifiee_at',
    ];

    /** La clé privée ne sort jamais : ni en JSON, ni dans un tableau. */
    protected $hidden = ['cle'];

    protected $casts = [
        'activee_at' => 'datetime', 'rapatrie_at' => 'datetime', 'verifiee_at' => 'datetime', 'a_rapatrier_depuis' => 'datetime',
        'a_rapatrier' => 'boolean', 'rapatrie' => 'decimal:6',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
