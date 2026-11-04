<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une discussion Telegram avec l'assistance (@tchin_ia_bot), reliée ou non à un compte Tchin (4 nov. 2026). */
class TelegramCompte extends Model
{
    protected $table = 'telegram_comptes';

    protected $fillable = ['chat_id', 'tg_user_id', 'tg_username', 'tg_nom', 'user_id', 'discussion_id', 'reponse_id', 'etat', 'relie_le', 'vu_le', 'messages'];

    protected $casts = ['etat' => 'array', 'relie_le' => 'datetime', 'vu_le' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Défait le lien avec le compte Tchin (la discussion Telegram reste, en assistance publique). */
    public function delier(): void
    {
        $this->forceFill(['user_id' => null, 'discussion_id' => null, 'reponse_id' => null, 'etat' => null, 'relie_le' => null])->save();
    }
}
