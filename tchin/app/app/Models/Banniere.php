<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Une bannière publicitaire de l'accueil (admin : /wintg/bannieres). */
class Banniere extends Model
{
    protected $table = 'bannieres';

    protected $fillable = ['image', 'titre', 'lien', 'actif', 'ordre'];

    protected $casts = ['actif' => 'boolean', 'ordre' => 'integer'];

    /** Le format demandé à l'admin ; l'image est recadrée à cette taille. */
    public const LARGEUR = 1600;

    public const HAUTEUR = 400;

    public function scopeActives($query)
    {
        return $query->where('actif', true)->orderBy('ordre')->orderBy('id');
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->image);
    }

    /** Un lien vers un autre site s'ouvre dans un nouvel onglet. */
    public function externe(): bool
    {
        return filled($this->lien) && ! str_starts_with($this->lien, rtrim((string) config('app.url'), '/'))
            && ! str_starts_with($this->lien, '/');
    }
}
