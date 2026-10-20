<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un dépôt demandé pour un coffre, à une échéance (App\Services\Coffres). */
class CoffreVersement extends Model
{
    protected $table = 'coffre_versements';

    protected $fillable = ['coffre_id', 'user_id', 'echeance_at', 'montant', 'frais', 'net', 'payin_token', 'statut', 'motif', 'paye_at'];

    protected $casts = [
        'echeance_at' => 'datetime',
        'paye_at'     => 'datetime',
    ];

    public function coffre()
    {
        return $this->belongsTo(Coffre::class);
    }
}
