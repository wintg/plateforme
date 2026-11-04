<?php

namespace App\Console\Commands;

use App\Models\ShopifyBoutique;
use App\Services\Shopify;
use Illuminate\Console\Command;

/**
 * Shopify (4 nov. 2026) : chaque jour, le jeton de renouvellement des boutiques calmes est renouvelé avant qu'il
 * n'expire (90 jours) ; sans cela, une boutique sans commande pendant 3 mois devrait rouvrir l'app Tchin.
 */
class ShopifyJetons extends Command
{
    protected $signature = 'shopify:jetons';

    protected $description = 'Renouvelle les jetons Shopify qui approchent de leur fin';

    public function handle(): int
    {
        $n = 0;
        ShopifyBoutique::whereNotNull('jeton_renouvellement')->whereNull('desinstallee_le')
            ->where('renouvellement_expire', '<', now()->addDays(60))
            ->get()
            ->each(function (ShopifyBoutique $b) use (&$n) {
                if (Shopify::jeton($b, true)) {
                    $n++;
                } else {
                    $this->warn('Jeton non renouvelé : '.$b->domaine);
                }
            });
        if ($n) {
            $this->info($n.' jeton(s) renouvelé(s).');
        }

        return self::SUCCESS;
    }
}
