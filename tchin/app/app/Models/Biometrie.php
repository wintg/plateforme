<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une clé biométrique d'appareil (WebAuthn) : voir App\Support\Biometrie. */
class Biometrie extends Model
{
    protected $table = 'biometries';

    protected $fillable = ['user_id', 'credential_id', 'cle_publique', 'alg', 'compteur', 'appareil', 'utilisee_at'];

    protected $casts = ['utilisee_at' => 'datetime', 'compteur' => 'integer', 'alg' => 'integer'];
}
