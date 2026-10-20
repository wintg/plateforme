<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une pièce jointe (photo, PDF, document) envoyée à Letou : gardée hors du web (storage/app/letou). */
class LetouPiece extends Model
{
    protected $table = 'letou_pieces';

    protected $fillable = ['user_id', 'message_id', 'genre', 'nom', 'mime', 'chemin', 'taille', 'texte'];
}
