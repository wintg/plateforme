<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ce que Letou retient d'un marchand d'une discussion à l'autre (ses préférences) ; le marchand peut l'effacer. */
class LetouMemoire extends Model
{
    protected $table = 'letou_memoires';

    protected $fillable = ['user_id', 'texte'];
}
