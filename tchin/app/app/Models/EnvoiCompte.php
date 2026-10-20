<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Un envoi à un autre compte Tchin depuis le scanner (27 sept. 2026) : de
 * l'argent (d'un solde pays à un solde pays du destinataire) ou des TRX.
 * Voir App\Services\EnvoisComptes.
 */
class EnvoiCompte extends Model
{
    protected $table = 'envois_comptes';

    protected $fillable = [
        'user_id', 'destinataire_id', 'cle', 'nature', 'de', 'vers', 'montant', 'frais', 'net', 'via',
        'transaction_out_id', 'transaction_in_id',
    ];

    protected function casts(): array
    {
        return ['montant' => 'float', 'frais' => 'float', 'net' => 'float'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function destinataire()
    {
        return $this->belongsTo(User::class, 'destinataire_id');
    }
}
