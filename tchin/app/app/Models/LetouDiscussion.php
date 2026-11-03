<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une discussion avec Letou (App\Services\LetouAgent). */
class LetouDiscussion extends Model
{
    protected $table = 'letou_discussions';

    protected $fillable = ['user_id', 'agent_id', 'titre', 'verrouillee', 'partage', 'reponse_id', 'apprise_at'];

    protected $casts = ['verrouillee' => 'boolean', 'apprise_at' => 'datetime'];

    /** La clé de l'adresse (?d=…) : 24 signes au hasard, jamais le numéro (3 nov. 2026). */
    protected static function booted(): void
    {
        static::creating(function (self $d) {
            $d->cle = $d->cle ?: \Illuminate\Support\Str::random(24);
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function agent()
    {
        return $this->belongsTo(LetouAgentPerso::class, 'agent_id');
    }

    public function messages()
    {
        return $this->hasMany(LetouMessage::class, 'discussion_id');
    }
}
