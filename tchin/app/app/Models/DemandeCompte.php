<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une demande déposée par Letou pour le marchand, que l'équipe accepte ou refuse (3 nov. 2026). */
class DemandeCompte extends Model
{
    protected $table = 'demandes_compte';

    protected $fillable = ['user_id', 'discussion_id', 'genre', 'valeur_actuelle', 'nouvelle_valeur', 'explication', 'analyse', 'avis',
        'pieces', 'statut', 'decide_par', 'decide_le', 'motif_decision'];

    protected $casts = ['pieces' => 'array', 'decide_le' => 'datetime'];

    public const GENRES = ['deblocage' => 'Débloquer le compte', 'entreprise' => 'Changer d’entreprise', 'nom' => 'Changer de nom', 'type_compte' => 'Changer de type de compte'];
    public const AVIS = ['favorable' => 'Favorable', 'defavorable' => 'Défavorable', 'a_verifier' => 'À vérifier'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
