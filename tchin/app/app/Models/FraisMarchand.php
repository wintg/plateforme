<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Des frais personnalisés pour un marchand (fiche du marchand, administration).
 * Sans ligne pour une opération, le tarif normal s'applique.
 */
class FraisMarchand extends Model
{
    protected $table = 'frais_marchands';

    /** Les opérations qui acceptent des frais personnalisés. */
    public const OPERATIONS = [
        'depot_mobile_money' => 'Recharge Mobile Money',
        'depot_crypto'       => 'Dépôt crypto (USDT, TRX, BNB, SOL, GRAM)',
        'retrait_mobile_money' => 'Retrait Mobile Money',
        'retrait_crypto'     => 'Retrait crypto (USDT, TRX, BNB, SOL, GRAM)',
    ];

    protected $fillable = ['user_id', 'operation', 'taux', 'minimum'];

    protected $casts = ['taux' => 'decimal:3', 'minimum' => 'decimal:6'];

    /** Le taux personnalisé (en fraction : 2,5 % → 0.025), ou null. */
    public static function taux(?int $userId, string $operation): ?float
    {
        if (! $userId) {
            return null;
        }
        $t = static::where('user_id', $userId)->where('operation', $operation)->value('taux');

        return $t === null ? null : round((float) $t / 100, 5);
    }

    /** Le minimum personnalisé (dans l'unité de l'opération), ou null. */
    public static function minimum(?int $userId, string $operation): ?float
    {
        if (! $userId) {
            return null;
        }
        $m = static::where('user_id', $userId)->where('operation', $operation)->value('minimum');

        return $m === null ? null : (float) $m;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
