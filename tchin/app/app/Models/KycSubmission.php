<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KycSubmission extends Model
{
    protected $fillable = [
        'user_id', 'role', 'doc_type',
        'doc_recto', 'doc_verso', 'selfie', 'selfie_doc',
        'status',
        // La vérification refaite (onglet KYC du profil).
        'nom', 'prenom', 'date_naissance', 'entreprise', 'doc_numero', 'doc_entreprise',
        'doc_expiration', 'vivacite',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance'  => 'date',
            'doc_expiration'  => 'date',
            'auto_rapport'    => 'array',
            'auto_verifie_le' => 'datetime',
            'reviewed_at'     => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
