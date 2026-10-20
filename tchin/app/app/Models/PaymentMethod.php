<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Un moyen de paiement, dans un pays, pour un sens donné.
 *
 * Chaque type n'autorise pas les deux sens : une carte encaisse mais ne verse
 * jamais, un virement bancaire verse mais n'encaisse pas. `sens()` dit ce qui
 * est permis, et l'administration ne propose que cela.
 */
class PaymentMethod extends Model
{
    protected $fillable = [
        'country', 'type', 'code', 'name', 'img', 'flow',
        'payin', 'payout', 'active', 'position', 'meta',
        // Tarifs en pour cent, un par sens permis. Publiés sur la page Tarifs ;
        // la facturation ne les lit pas encore.
        'payin_fee', 'payout_fee',
    ];

    protected $casts = [
        'payin'    => 'boolean',
        'payout'   => 'boolean',
        'active'   => 'boolean',
        'position' => 'integer',
        'meta'     => 'array',
        'payin_fee'  => 'float',
        'payout_fee' => 'float',
    ];

    /** Les types, et le nom qu'on leur donne à l'écran. */
    public const TYPES = [
        'mobile_money' => 'Mobile Money',
        'card'         => 'Carte bancaire',
        'crypto'       => 'Crypto',
        'bank'         => 'Virement bancaire',
    ];

    /**
     * Ce que le type autorise : [encaissement, versement].
     *
     * Une carte ne verse pas — aucun réseau de carte ne fait de virement vers
     * un porteur. Un virement bancaire, lui, ne sert qu'à sortir.
     */
    public static function sens(string $type): array
    {
        return match ($type) {
            'card'   => ['payin' => true,  'payout' => false],
            'bank'   => ['payin' => false, 'payout' => true],
            default  => ['payin' => true,  'payout' => true],
        };
    }
}
