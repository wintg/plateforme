<?php

namespace App\Support;

use App\Models\Transaction;

/**
 * D'où vient un paiement (4 nov. 2026) : une boutique Shopify, WooCommerce ou un bouton WordPress. Le genre (« kind »)
 * du lien de paiement le dit ; les transactions montrent le logo en pastille et « Canal : … », Letou peut filtrer.
 */
class Canaux
{
    public const LISTE = [
        'shopify'     => ['nom' => 'Shopify', 'logo' => 'images/integrations/shopify.jpg'],
        'woocommerce' => ['nom' => 'WooCommerce', 'logo' => 'images/integrations/woocommerce-tuile.svg'],
        'wordpress'   => ['nom' => 'WordPress', 'logo' => 'images/integrations/wordpress.jpg'],
    ];

    /** Le canal d'une transaction (['nom', 'logo' en URL]), ou null. */
    public static function de(Transaction $tx): ?array
    {
        $c = self::LISTE[$tx->paymentLink?->kind ?? ''] ?? null;

        return $c ? ['nom' => $c['nom'], 'logo' => asset($c['logo'])] : null;
    }

    /** L'origine d'un paiement créé par l'API : l'en-tête X-Tchin-Origine, sinon l'extension WordPress (son agent). */
    public static function origine(\Illuminate\Http\Request $r, ?string $description): ?string
    {
        $dit = strtolower((string) $r->header('X-Tchin-Origine'));
        if (in_array($dit, ['woocommerce', 'wordpress'], true)) {
            return $dit;
        }
        if (! str_starts_with((string) $r->userAgent(), 'TchinWooCommerce/')) {
            return null;
        }

        return preg_match('/^(Commande n°|Order (#|n°|no))/iu', trim((string) $description)) ? 'woocommerce' : 'wordpress';
    }
}
