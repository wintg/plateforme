<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Shopify (4 nov. 2026) : un marchand demande l'app Tchin de sa boutique (tchin.tech/shopify). Shopify n'autorise
 * l'app d'attente qu'une boutique par app : Wintg la crée (travail/integrations/shopify/app/nouveau-marchand.sh), puis
 * `php artisan shopify:demandes --prete=ID --lien=…` envoie le lien d'installation au marchand.
 */
class ShopifyDemande extends Model
{
    protected $fillable = ['user_id', 'domaine', 'statut', 'lien', 'client_id', 'note'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
