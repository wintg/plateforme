<?php

namespace App\Support;

use Illuminate\Support\Str;

class Logo
{
    /** Une empreinte par fichier et par requête : `filemtime` n'est appelé qu'une fois. */
    private static array $empreintes = [];

    /**
     * L'URL publique d'un logo de moyen de paiement.
     *
     * Trois formes acceptées, parce que trois sources les écrivent : une URL
     * complète (logo distant), un chemin absolu du site (/images/moyens/btc.svg)
     * ou un simple nom de fichier, hérité de la configuration, qu'on va chercher
     * dans images/operators.
     *
     * L'URL porte la date du fichier. Les images sont servies avec une semaine
     * de cache : sans cette empreinte, remplacer un logo sans le renommer
     * laisserait les visiteurs sur l'ancien pendant sept jours.
     */
    public static function url(?string $img): ?string
    {
        if (! $img) {
            return null;
        }

        // Logo distant : ni son contenu ni son cache ne nous appartiennent.
        if (Str::startsWith($img, ['http://', 'https://'])) {
            return $img;
        }

        $chemin = Str::startsWith($img, '/') ? ltrim($img, '/') : 'images/operators/'.$img;

        if (! array_key_exists($chemin, self::$empreintes)) {
            // La racine servie, pas `public_path()` : voir config/tchin.php.
            $fichier = rtrim(config('tchin.racine_web'), '/').'/'.$chemin;
            self::$empreintes[$chemin] = is_file($fichier) ? filemtime($fichier) : null;
        }

        $url = asset($chemin);

        return self::$empreintes[$chemin] ? $url.'?v='.self::$empreintes[$chemin] : $url;
    }
}
