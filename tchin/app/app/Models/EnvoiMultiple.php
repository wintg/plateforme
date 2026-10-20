<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un multi-envoi : plusieurs destinataires payés en une fois (App\Services\EnvoisMultiples). */
class EnvoiMultiple extends Model
{
    protected $table = 'envois_multiples';

    protected $fillable = [
        'jeton', 'user_id', 'genre', 'cle', 'nb', 'total_recu', 'total_frais', 'total_debite', 'statut', 'resultat', 'fini_at', 'transferts',
    ];

    protected $casts = [
        'total_recu' => 'decimal:6', 'total_frais' => 'decimal:6', 'total_debite' => 'decimal:6',
        'resultat' => 'array', 'fini_at' => 'datetime', 'transferts' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
