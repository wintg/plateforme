<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un essai de connexion au panneau (réussi ou non). */
class Connexion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'username_tape', 'ip', 'navigateur', 'reussie', 'motif'];

    protected function casts(): array
    {
        return ['reussie' => 'boolean', 'created_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Le motif d'un refus, en clair. */
    public function motifLisible(): string
    {
        return match ($this->motif) {
            'mot_de_passe' => 'Mot de passe incorrect',
            'inconnu' => 'Identifiant inconnu',
            'desactive' => 'Compte désactivé',
            'bloque' => 'Trop d\'essais',
            default => $this->reussie ? 'Connecté' : 'Refusé',
        };
    }

    /** Le navigateur et le système, en court (« Chrome · Windows »). */
    public function appareil(): string
    {
        $ua = (string) $this->navigateur;
        $nav = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            str_contains($ua, 'curl') => 'curl',
            default => 'Autre',
        };
        $sys = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => '',
        };

        return trim($nav.($sys ? ' · '.$sys : ''));
    }
}
