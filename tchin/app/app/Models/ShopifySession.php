<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une session de paiement ou de remboursement de l'app officielle Shopify. Voir App\Services\ShopifyPaiements. */
class ShopifySession extends Model
{
    protected $fillable = ['shopify_boutique_id', 'sorte', 'shopify_id', 'gid', 'groupe', 'paiement_id', 'jeton', 'montant', 'test',
        'payment_link_id', 'lien_retrait_id', 'retrait_jeton', 'rembourse', 'email', 'annuler_url', 'suite_url', 'statut', 'attente_expire', 'erreur'];

    protected $casts = [
        'test'           => 'boolean',
        'email'          => 'encrypted',
        'attente_expire' => 'datetime',
    ];

    protected $hidden = ['email'];

    public function boutique()
    {
        return $this->belongsTo(ShopifyBoutique::class, 'shopify_boutique_id');
    }

    public function paymentLink()
    {
        return $this->belongsTo(PaymentLink::class);
    }

    public function lienRetrait()
    {
        return $this->belongsTo(LienRetrait::class);
    }
}
