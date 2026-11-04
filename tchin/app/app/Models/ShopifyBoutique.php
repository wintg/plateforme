<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une boutique Shopify reliée (ou en train d'être reliée) à un compte Tchin. Voir App\Services\Shopify. */
class ShopifyBoutique extends Model
{
    protected $fillable = ['domaine', 'sorte', 'client_id', 'user_id', 'api_app_id', 'jeton_acces', 'jeton_expire', 'jeton_renouvellement', 'renouvellement_expire', 'portees', 'nom', 'devise', 'developpement', 'nom_moyen', 'relance', 'annuler_apres', 'mode',
        'liaison', 'liaison_expire', 'installee_le', 'desinstallee_le'];

    protected $casts = [
        'jeton_acces'     => 'encrypted',
        'jeton_renouvellement'  => 'encrypted',
        'jeton_expire'          => 'datetime',
        'renouvellement_expire' => 'datetime',
        'developpement'   => 'boolean',
        'relance'         => 'boolean',
        'annuler_apres'   => 'integer',
        'liaison_expire'  => 'datetime',
        'installee_le'    => 'datetime',
        'desinstallee_le' => 'datetime',
    ];

    protected $hidden = ['jeton_acces', 'jeton_renouvellement', 'liaison'];

    /** La boutique de l'app d'attente (moyen de paiement manuel « Tchin »), par son domaine. */
    public static function attente(?string $domaine): ?self
    {
        return $domaine ? self::where('domaine', $domaine)->where('sorte', 'attente')->first() : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function apiApp()
    {
        return $this->belongsTo(ApiApp::class);
    }

    public function commandes()
    {
        return $this->hasMany(ShopifyCommande::class);
    }

    /** Installée, reliée à un compte et à une application : les commandes peuvent être payées avec Tchin. */
    public function prete(): bool
    {
        return $this->jeton_acces && ! $this->desinstallee_le && $this->user_id && $this->api_app_id
            && $this->apiApp && (int) $this->apiApp->user_id === (int) $this->user_id;
    }
}
