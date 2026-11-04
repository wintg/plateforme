<?php

namespace App\Console\Commands;

use App\Models\ShopifyApp;
use App\Services\Shopify;
use Illuminate\Console\Command;

/**
 * Shopify (4 nov. 2026) : enregistre une app Shopify de Tchin (l'app personnalisée d'un marchand). La clé secrète est
 * lue sur l'entrée standard (jamais en argument : elle apparaîtrait dans la liste des processus), puis gardée chiffrée.
 *   printf '%s' "$SECRET" | php artisan shopify:app-cle <client_id> --domaine=boutique.myshopify.com --nom="Tchin - Boutique"
 */
class ShopifyAppCle extends Command
{
    protected $signature = 'shopify:app-cle {client_id} {--domaine= : la boutique de l\'app personnalisée (vide : toutes)} {--nom=Tchin}';

    protected $description = 'Enregistre une app Shopify (clé secrète lue sur l\'entrée standard)';

    public function handle(): int
    {
        $id = trim((string) $this->argument('client_id'));
        $secret = trim((string) stream_get_contents(STDIN));
        $domaine = $this->option('domaine') ? Shopify::domaine($this->option('domaine')) : null;
        if (! preg_match('/^[a-f0-9]{32}$/', $id) || strlen($secret) < 20) {
            $this->error('Client ID (32 caractères) ou clé secrète invalide.');

            return self::FAILURE;
        }
        if ($this->option('domaine') && ! $domaine) {
            $this->error('Domaine invalide : boutique.myshopify.com');

            return self::FAILURE;
        }
        ShopifyApp::updateOrCreate(['client_id' => $id], ['nom' => mb_substr((string) $this->option('nom'), 0, 80), 'client_secret' => $secret, 'domaine' => $domaine]);
        $this->info('App enregistrée'.($domaine ? ' pour '.$domaine : ' pour toutes les boutiques').'.');

        return self::SUCCESS;
    }
}
