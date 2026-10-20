<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un écran client (tablette ou téléphone face au client) associé à un compte Business (App\Services\Caisse). */
class EcranCaisse extends Model
{
    protected $table = 'ecrans_caisse';

    protected $fillable = ['user_id', 'uid', 'nom', 'jeton', 'code', 'code_expire', 'associe_le', 'vu_le', 'retire_le'];

    protected $hidden = ['jeton'];

    protected $casts = [
        'code_expire' => 'datetime',
        'associe_le'  => 'datetime',
        'vu_le'       => 'datetime',
        'retire_le'   => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
