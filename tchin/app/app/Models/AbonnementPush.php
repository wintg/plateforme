<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un navigateur abonné aux notifications push d'un compte (App\Services\WebPush). */
class AbonnementPush extends Model
{
    protected $table = 'abonnements_push';

    protected $fillable = ['user_id', 'empreinte', 'endpoint', 'p256dh', 'auth', 'appareil', 'dernier_envoi'];

    protected $casts = ['dernier_envoi' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** L'empreinte d'une adresse push, pour la retrouver sans comparer de longs textes. */
    public static function empreinte(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }
}
