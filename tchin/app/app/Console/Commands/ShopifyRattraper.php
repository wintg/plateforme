<?php

namespace App\Console\Commands;

use App\Models\ShopifyCommande;
use App\Services\Shopify;
use Illuminate\Console\Command;

/**
 * Shopify (4 nov. 2026) : toutes les 5 minutes, les commandes Shopify encore à payer des dernières 48 heures sont
 * relues, au cas où le webhook de Tchin se perdrait ou que Shopify refuse un instant de marquer la commande payée.
 */
class ShopifyRattraper extends Command
{
    protected $signature = 'shopify:rattraper';

    protected $description = 'Marque payées chez Shopify les commandes payées avec Tchin (rattrapage)';

    public function handle(): int
    {
        $n = 0;
        ShopifyCommande::where('statut', 'pending')->whereNotNull('payment_link_id')->where('created_at', '>', now()->subDays(2))
            ->orderBy('id')->limit(100)->get()
            ->each(function (ShopifyCommande $c) use (&$n) {
                if (Shopify::synchroniser($c, 'rattrapage') === 'payée') {
                    $n++;
                }
            });
        if ($n) {
            $this->info($n.' commande(s) marquée(s) payée(s).');
        }

        return self::SUCCESS;
    }
}
