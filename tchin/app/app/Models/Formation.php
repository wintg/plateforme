<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une formation de Wintg Académie (etude.wintg.group), écrite dans l'admin de Tchin. Elle a des leçons. */
class Formation extends Model
{
    protected $fillable = ['titre', 'slug', 'produit', 'resume', 'couverture', 'contenu', 'duree', 'niveau', 'objectifs', 'publiee', 'ordre'];

    protected $casts = ['publiee' => 'boolean'];

    /** Les produits : la clé et le nom affiché (pas de logo de produit sur l'Académie). */
    public const PRODUITS = ['tchin' => 'Tchin', 'letou' => 'Letou', 'wintg' => 'Wintg', 'argent' => 'Argent', 'autre' => 'Autres'];

    public function lecons()
    {
        return $this->hasMany(FormationLecon::class)->orderBy('ordre')->orderBy('id');
    }

    public function nomProduit(): string
    {
        return self::PRODUITS[$this->produit] ?? ucfirst((string) $this->produit);
    }

    public function urlCouverture(): ?string
    {
        return $this->couverture ? rtrim(config('tchin.url', 'https://tchin.tech'), '/').'/'.ltrim($this->couverture, '/') : null;
    }

    /** Les objectifs, une ligne chacun. */
    public function listeObjectifs(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->objectifs))));
    }

    public function scopePubliees($q)
    {
        return $q->where('publiee', true)->orderBy('ordre')->orderByDesc('id');
    }
}
