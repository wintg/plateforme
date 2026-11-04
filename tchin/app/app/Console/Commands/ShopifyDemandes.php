<?php

namespace App\Console\Commands;

use App\Mail\MessageAdmin;
use App\Models\ShopifyDemande;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Shopify (4 nov. 2026) : les demandes d'app des marchands (tchin.tech/shopify).
 *   php artisan shopify:demandes                                   les demandes en attente
 *   php artisan shopify:demandes --prete=12 --lien=https://…       l'app est prête : le lien part au marchand
 *   php artisan shopify:demandes --refuser=12 --note="…"            refus, avec un mot pour le marchand
 * L'app elle-même : travail/integrations/shopify/app/nouveau-marchand.sh (création, déploiement, clé).
 */
class ShopifyDemandes extends Command
{
    protected $signature = 'shopify:demandes {--prete= : la demande dont l\'app est prête} {--lien= : son lien d\'installation} {--client= : le client_id de son app} {--refuser= : la demande refusée} {--note= : un mot pour le marchand}';

    protected $description = 'Les demandes d\'app Shopify des marchands';

    public function handle(): int
    {
        if ($id = $this->option('prete')) {
            return $this->prete((int) $id);
        }
        if ($id = $this->option('refuser')) {
            $d = ShopifyDemande::find((int) $id);
            if (! $d) {
                $this->error('Demande introuvable.');

                return self::FAILURE;
            }
            $d->forceFill(['statut' => 'refusee', 'note' => mb_substr((string) $this->option('note'), 0, 250) ?: null])->save();
            $this->info('Demande '.$d->id.' refusée.');

            return self::SUCCESS;
        }
        $liste = ShopifyDemande::with('user')->whereIn('statut', ['nouvelle'])->orderBy('id')->get();
        if ($liste->isEmpty()) {
            $this->info('Aucune demande en attente.');
        }
        foreach ($liste as $d) {
            $this->line($d->id.'  '.$d->created_at->format('d/m H:i').'  '.$d->domaine.'  '.($d->user?->email ?? '?').' (#'.$d->user_id.')');
        }

        return self::SUCCESS;
    }

    private function prete(int $id): int
    {
        $d = ShopifyDemande::with('user')->find($id);
        $lien = trim((string) $this->option('lien'));
        // Le lien d'installation d'une app personnalisée : chez Shopify, en https.
        $hote = (string) parse_url($lien, PHP_URL_HOST);
        if (! $d || ! str_starts_with($lien, 'https://') || ! preg_match('/(^|\.)(shopify\.com|myshopify\.com)$/', $hote)) {
            $this->error('Demande introuvable, ou lien d’installation Shopify invalide.');

            return self::FAILURE;
        }
        $client = (string) $this->option('client');
        $d->forceFill(['statut' => 'prete', 'lien' => $lien, 'client_id' => preg_match('/^[a-f0-9]{32}$/', $client) ? $client : $d->client_id])->save();
        if ($d->user) {
            Mail::to($d->user->email)->send(new MessageAdmin(
                $d->user,
                'Votre app Tchin pour Shopify est prête',
                "L'app Tchin de votre boutique ".$d->domaine." est prête.\n\nInstallez-la avec le bouton ci-dessous : Shopify vous ramènera sur tchin.tech pour relier la boutique à votre application Tchin. Le lien est aussi sur votre page Shopify (tchin.tech/shopify).\n\nEnsuite, dans Shopify : le moyen de paiement manuel « Tchin », les blocs « Payer avec Tchin » et la devise XOF. La marche à suivre est sur votre page Shopify et sur doc.wintg.group/tchin/shopify.",
                $lien,
                'Installer l’app Tchin',
            ));
        }
        $this->info('Demande '.$d->id.' prête : lien envoyé à '.($d->user?->email ?? '?').'.');

        return self::SUCCESS;
    }
}
