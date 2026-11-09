<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un message d'une discussion : « moi » (le marchand) ou « letou ». */
class LetouMessage extends Model
{
    protected $table = 'letou_messages';

    protected $fillable = ['discussion_id', 'role', 'texte', 'carte', 'live', 'humeur', 'etapes', 'reponse_avant', 'avis', 'visuels', 'voix', 'fournisseur'];

    protected $casts = ['carte' => 'array', 'live' => 'boolean', 'etapes' => 'array', 'visuels' => 'array'];

    public function discussion()
    {
        return $this->belongsTo(LetouDiscussion::class, 'discussion_id');
    }

    public function pieces()
    {
        return $this->hasMany(LetouPiece::class, 'message_id');
    }
}
