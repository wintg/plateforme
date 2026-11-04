<?php

namespace App\Console\Commands;

use App\Models\ShopifyCommande;
use App\Services\Shopify;
use Illuminate\Console\Command;

/**
 * Shopify (4 nov. 2026) : toutes les 10 minutes, le suivi des commandes pas encore payées.
 * - relance par e-mail 30 min après la commande, puis 24 h après (si la boutique le veut) ;
 * - annulation chez Shopify passé le délai choisi par le marchand (48 h par défaut, « jamais » possible).
 */
class ShopifySuivi extends Command
{
    protected $signature = 'shopify:suivi';

    protected $description = 'Relance les clients Shopify qui n\'ont pas payé, annule les commandes jamais payées';

    public function handle(): int
    {
        $bilan = [];
        $compter = function (string $r) use (&$bilan) {
            $bilan[$r] = ($bilan[$r] ?? 0) + 1;
        };
        $base = fn () => ShopifyCommande::where('statut', 'pending')->whereNotNull('payment_link_id')
            ->whereHas('boutique', fn ($q) => $q->whereNull('desinstallee_le'))->with('boutique.apiApp')->orderBy('id')->limit(50);

        // 1re relance : 30 minutes après la commande (jusqu'à 3 jours).
        $base()->where('relances', 0)->where('created_at', '<', now()->subMinutes(30))->where('created_at', '>', now()->subDays(3))
            ->get()->each(fn (ShopifyCommande $c) => $compter('relance 1 : '.Shopify::relancer($c)));

        // 2e relance : 24 heures après (et au moins 12 h après la 1re), sauf si l'annulation tombe à ce moment-là.
        $base()->where('relances', 1)->where('created_at', '<', now()->subHours(24))->where('created_at', '>', now()->subDays(8))
            ->where('relance_le', '<', now()->subHours(12))
            ->get()->each(function (ShopifyCommande $c) use ($compter) {
                $h = (int) $c->boutique->annuler_apres;
                if ($h > 0 && $h <= 25) {
                    $c->forceFill(['relances' => 2])->save();

                    return;
                }
                $compter('relance 2 : '.Shopify::relancer($c));
            });

        // Annulation : passé le délai de la boutique.
        $base()->whereHas('boutique', fn ($q) => $q->where('annuler_apres', '>', 0))->where('created_at', '<', now()->subHours(24))
            ->get()->filter(fn (ShopifyCommande $c) => Shopify::limite($c)?->isPast())
            ->each(fn (ShopifyCommande $c) => $compter('annulation : '.Shopify::annuler($c)));

        foreach ($bilan as $quoi => $n) {
            $this->info($quoi.' × '.$n);
        }

        return self::SUCCESS;
    }
}
