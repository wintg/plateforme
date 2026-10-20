<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un transfert entre comptes PayDunya qui suit un mouvement entre soldes (App\Services\TresoreriePaydunya). */
class TransfertTresorerie extends Model
{
    protected $table = 'transferts_tresorerie';

    protected $fillable = [
        'origine', 'transaction_id', 'de', 'vers', 'montant', 'jeton', 'soumis_at', 'statut', 'tentatives', 'erreur', 'fait_at',
    ];

    protected $casts = ['soumis_at' => 'datetime', 'fait_at' => 'datetime'];
}
