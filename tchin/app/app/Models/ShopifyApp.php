<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une app Shopify de Tchin (publique, ou personnalisée pour une boutique). Voir App\Services\Shopify::apps(). */
class ShopifyApp extends Model
{
    protected $fillable = ['nom', 'client_id', 'client_secret', 'domaine'];

    protected $casts = ['client_secret' => 'encrypted'];

    protected $hidden = ['client_secret'];
}
