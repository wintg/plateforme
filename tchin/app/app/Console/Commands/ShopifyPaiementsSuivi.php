<?php

namespace App\Console\Commands;

use App\Models\ShopifySession;
use App\Services\ShopifyPaiements;
use Illuminate\Console\Command;

/**
 * Shopify (4 nov. 2026), l'app officielle : toutes les 5 minutes,
 * - les sessions de paiement encore ouvertes ou en attente (2 jours) sont relues : un avis de Tchin perdu, une session
 *   en attente qui expire, une résolution que Shopify n'avait pas prise ;
 * - les remboursements : lien de retrait à créer (réessai), retrait fait → résolu, échoué ou non récupéré → rejeté.
 */
class ShopifyPaiementsSuivi extends Command
{
    protected $signature = 'shopify:paiements';

    protected $description = 'Suivi des paiements et remboursements de l\'app officielle Shopify';

    public function handle(): int
    {
        if (! ShopifyPaiements::app()) {
            return self::SUCCESS; // l'app officielle n'est pas encore acceptée par Shopify
        }
        $bilan = [];
        ShopifySession::where('sorte', 'paiement')->whereIn('statut', ['ouverte', 'en_attente'])->where('created_at', '>', now()->subDays(2))
            ->where('updated_at', '<', now()->subMinute())->orderBy('id')->limit(100)->get()
            ->each(function (ShopifySession $s) use (&$bilan) {
                $r = ShopifyPaiements::suivre($s, 'rattrapage');
                $bilan['paiement '.$r] = ($bilan['paiement '.$r] ?? 0) + 1;
            });
        ShopifySession::where('sorte', 'remboursement')->whereIn('statut', ['ouverte', 'en_attente'])->orderBy('id')->limit(100)->get()
            ->each(function (ShopifySession $r) use (&$bilan) {
                $x = $r->statut === 'ouverte'
                    ? ($r->lien_retrait_id ? 'en_attente' : ($r->erreur ? ShopifyPaiements::rejeterRemboursement($r, str_replace(' (Shopify pas encore prévenu)', '', $r->erreur)) : ShopifyPaiements::rembourser($r)))
                    : ShopifyPaiements::suivreRemboursement($r);
                $bilan['remboursement '.$x] = ($bilan['remboursement '.$x] ?? 0) + 1;
            });
        foreach ($bilan as $quoi => $n) {
            $this->info($quoi.' × '.$n);
        }

        return self::SUCCESS;
    }
}
