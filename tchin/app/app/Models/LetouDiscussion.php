<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une discussion avec Letou (App\Services\LetouAgent). */
class LetouDiscussion extends Model
{
    protected $table = 'letou_discussions';

    protected $fillable = ['user_id', 'titre', 'verrouillee', 'reponse_id', 'apprise_at'];

    protected $casts = ['verrouillee' => 'boolean', 'apprise_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function messages()
    {
        return $this->hasMany(LetouMessage::class, 'discussion_id');
    }
}
