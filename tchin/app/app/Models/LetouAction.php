<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ce que Letou propose de faire, en attente de la confirmation du marchand. */
class LetouAction extends Model
{
    protected $table = 'letou_actions';

    protected $fillable = ['user_id', 'discussion_id', 'message_id', 'call_id', 'reponse_id', 'outil', 'arguments', 'statut', 'resultat', 'live', 'fil'];

    protected $casts = ['arguments' => 'array', 'resultat' => 'array', 'live' => 'boolean', 'fil' => 'array'];
}
