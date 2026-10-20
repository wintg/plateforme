<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un coffre de la banque Tchin (App\Services\Coffres). */
class Coffre extends Model
{
    protected $fillable = [
        'jeton', 'user_id', 'contrat_id', 'pays', 'methode', 'telephone', 'montant', 'frequence_unite', 'frequence_n',
        'taux_depot', 'vers_methode', 'vers_tel', 'debut_at', 'fin_at', 'prochaine_at', 'solde', 'deposes', 'manques',
        'manques_suite', 'statut', 'retrait_argent_id', 'verse_net', 'motif', 'debloque_at',
    ];

    protected $casts = [
        'taux_depot'   => 'decimal:5',
        'debut_at'     => 'datetime',
        'fin_at'       => 'datetime',
        'prochaine_at' => 'datetime',
        'debloque_at'  => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function versements()
    {
        return $this->hasMany(CoffreVersement::class);
    }
}
