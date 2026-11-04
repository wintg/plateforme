<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une commande Shopify à payer avec Tchin : son lien de paiement, et si elle est marquée payée chez Shopify. */
class ShopifyCommande extends Model
{
    protected $fillable = ['shopify_boutique_id', 'commande_id', 'nom', 'montant', 'payment_link_id', 'statut', 'relances', 'relance_le', 'mode', 'page_commande',
        'payee_le', 'marquee_le', 'annulee_le', 'erreur'];

    protected $casts = [
        'payee_le'   => 'datetime',
        'marquee_le' => 'datetime',
        'relance_le' => 'datetime',
        'annulee_le' => 'datetime',
    ];

    public function boutique()
    {
        return $this->belongsTo(ShopifyBoutique::class, 'shopify_boutique_id');
    }

    public function paymentLink()
    {
        return $this->belongsTo(PaymentLink::class);
    }
}
