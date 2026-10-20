<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * Les sept photos de profil proposées d'office (Profil, bouton appareil photo).
 * L'administration les gère (/wintg/avatars) ; chacune vit dans un réglage.
 *
 * Un marchand qui en choisit une ne garde pas l'image mais son numéro
 * (`users.avatar` = « defaut:3 ») : si l'admin la remplace, tous ceux qui
 * l'avaient choisie voient la nouvelle, et rien ne pointe vers un fichier
 * effacé.
 */
class AvatarsDefaut
{
    public const NOMBRE = 7;

    public const PREFIXE = 'defaut:';

    public static function cle(int $n): string
    {
        return 'avatar_defaut_'.$n;
    }

    /** Le chemin (disque public) de la photo n, ou null si la case est vide. */
    public static function chemin(int $n): ?string
    {
        return ($n >= 1 && $n <= self::NOMBRE) ? (Setting::get(self::cle($n)) ?: null) : null;
    }

    public static function url(int $n): ?string
    {
        $chemin = self::chemin($n);

        return $chemin ? Storage::disk('public')->url($chemin) : null;
    }

    /** [n => url] pour les cases remplies seulement. */
    public static function disponibles(): array
    {
        $liste = [];
        for ($n = 1; $n <= self::NOMBRE; $n++) {
            if ($url = self::url($n)) {
                $liste[$n] = $url;
            }
        }

        return $liste;
    }

    /** Ce `users.avatar` désigne-t-il une photo par défaut (« defaut:3 ») ? */
    public static function numero(?string $avatar): ?int
    {
        return ($avatar && str_starts_with($avatar, self::PREFIXE)) ? (int) substr($avatar, strlen(self::PREFIXE)) : null;
    }

    /** Une photo envoyée par le marchand lui-même, qu'on peut effacer du disque ? */
    public static function estUnEnvoi(?string $avatar): bool
    {
        return $avatar !== null && str_starts_with($avatar, 'avatars/');
    }
}
