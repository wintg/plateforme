<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Un administrateur du panneau. Connexion par identifiant (sans tenir compte des majuscules) et mot de passe.
 */
#[Fillable(['username', 'name', 'password', 'actif', 'cree_par'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'actif' => 'boolean',
            'derniere_connexion_at' => 'datetime',
            'mot_de_passe_change_at' => 'datetime',
        ];
    }

    /** Retrouve un administrateur par son identifiant, quelle que soit la casse tapée. */
    public static function parIdentifiant(string $identifiant): ?self
    {
        $identifiant = mb_strtolower(trim($identifiant));

        return $identifiant === '' ? null : static::query()->whereRaw('lower(username) = ?', [$identifiant])->first();
    }

    /** Le nom affiché (le nom s'il y en a un, sinon l'identifiant). */
    public function affiche(): string
    {
        return $this->name ?: $this->username;
    }

    /** Les initiales pour la pastille. */
    public function initiales(): string
    {
        $mots = preg_split('/\s+/', trim($this->affiche())) ?: [];
        $i = mb_substr($mots[0] ?? '?', 0, 1).mb_substr($mots[1] ?? '', 0, 1);

        return mb_strtoupper($i);
    }

    public function createur()
    {
        return $this->belongsTo(self::class, 'cree_par');
    }
}
