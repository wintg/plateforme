<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une ressource d'étude de Letou : donnée par l'admin, ou apprise d'une discussion. */
class LetouRessource extends Model
{
    protected $table = 'letou_ressources';

    protected $fillable = ['titre', 'contenu', 'origine', 'fichier', 'discussion_id', 'actif'];

    protected $casts = ['actif' => 'boolean'];
}
