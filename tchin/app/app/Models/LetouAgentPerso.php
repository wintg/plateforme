<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Un agent créé par le marchand (21 oct. 2026) : un nom, un rôle (ses consignes), les groupes d'outils qu'il peut
 * utiliser, une couleur. Il répond dans les discussions qui lui sont assignées et fait les tâches qu'on lui confie.
 */
class LetouAgentPerso extends Model
{
    protected $table = 'letou_agents';

    protected $fillable = ['user_id', 'nom', 'role', 'outils', 'couleur'];

    protected $casts = ['outils' => 'array'];

    /** Les groupes d'outils : nom montré, et ce qu'ils permettent. */
    public const GROUPES = [
        'compte' => ['Lire le compte', 'Soldes, ventes, rapports, graphiques et fichiers'],
        'liens' => ['Liens et formulaires', 'Créer, modifier, supprimer liens, formulaires et liens de retrait'],
        'argent' => ['Argent', 'Envoyer, retirer, déplacer (toujours avec votre Tchin PIN)'],
        'dev' => ['Développeur', 'Applications API, clés publiques, code'],
        'taches' => ['Tâches', 'Programmer et arrêter des tâches'],
    ];

    public function fiche(): array
    {
        return ['id' => $this->id, 'nom' => $this->nom, 'role' => $this->role, 'outils' => array_values($this->outils ?: []), 'couleur' => $this->couleur];
    }
}
