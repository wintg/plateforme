<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un paiement par visage au TPE d'un compte Business (App\Services\PaiementsVisage). */
class PaiementVisage extends Model
{
    protected $table = 'paiements_visage';

    protected $fillable = ['marchand_id', 'client_id', 'cle', 'montant', 'pays', 'statut', 'motif', 'images', 'rapport', 'score', 'de', 'envoi_id', 'traite_le',
        // Le paiement en caisse (20 oct. 2026) : l'écran client, l'application de l'API, son identifiant public.
        'jeton', 'ecran_id', 'api_app_id', 'env', 'reference', 'callback_url', 'essais'];

    protected $casts = [
        'images'    => 'array',
        'rapport'   => 'array',
        'traite_le' => 'datetime',
    ];

    public function marchand()
    {
        return $this->belongsTo(User::class, 'marchand_id');
    }

    public function ecran()
    {
        return $this->belongsTo(EcranCaisse::class, 'ecran_id');
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }
}
