<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un gain de cashback (29 sept. 2026) : des « Tchin » (1 Tchin = 1 F) versés sur
 * la carte cadeau du client après une opération — pour l'instant chaque dépôt
 * réussi (App\Services\Cashbacks). Non retirable.
 */
class Cashback extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'base_xof' => 'decimal:2',
            'taux'     => 'decimal:5',
            'tchin'    => 'integer',
            'gratte_le' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
