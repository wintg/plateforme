<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un transfert d'un Mobile Money à un autre, depuis l'espace connecté (App\Services\Transferts). */
class Transfert extends Model
{
    protected $table = 'transferts';

    protected $fillable = [
        'jeton', 'user_id', 'cle', 'de_pays', 'de_methode', 'de_tel', 'vers_pays', 'vers_methode', 'vers_tel',
        'montant', 'taux_depot', 'taux_retrait', 'frais_depot', 'frais_retrait', 'frais', 'net', 'statut',
        'payin_token', 'paye_at', 'retrait_argent_id', 'rendu_pays', 'rendu_montant', 'motif', 'fini_at', 'envoi_prevu_at',
    ];

    protected $casts = [
        'taux_depot' => 'decimal:5', 'taux_retrait' => 'decimal:5',
        'paye_at' => 'datetime', 'fini_at' => 'datetime', 'envoi_prevu_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function retrait()
    {
        return $this->belongsTo(RetraitArgent::class, 'retrait_argent_id');
    }
}
