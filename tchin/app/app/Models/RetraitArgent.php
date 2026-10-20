<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un retrait Mobile Money du tableau de bord (App\Services\RetraitsArgent). */
class RetraitArgent extends Model
{
    protected $table = 'retraits_argent';

    protected $fillable = [
        'jeton', 'user_id', 'transaction_id', 'cle', 'pays_source', 'pays_reception', 'methode', 'telephone',
        'montant', 'taux_frais', 'frais', 'net', 'etape', 'statut', 'jeton_transfert', 'transfert_soumis_at',
        'transfere_at', 'jeton_versement', 'soumis_at', 'soumissions', 'statut_pd', 'tentatives', 'erreur',
        'motif', 'fini_at', 'lot_id', 'ordre', 'repartition', 'frais_transfert', 'transfert_id', 'coffre_id',
    ];

    protected $casts = [
        'taux_frais' => 'decimal:5', 'repartition' => 'array',
        'transfert_soumis_at' => 'datetime', 'transfere_at' => 'datetime', 'soumis_at' => 'datetime', 'fini_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }
}
