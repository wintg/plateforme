<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * La page « Configuration httpd » : les sites de Caddy (un fichier par site dans /etc/caddy/sites).
 * Le panneau ne lit pas /etc : wintg-reglages (root) écrit donnees/httpd.json (sites, contenu, certificats, versions).
 * Une modification part comme une demande (« httpd ») : le serveur vérifie, teste toute la configuration de Caddy,
 * recharge, contrôle que les sites répondent encore, sinon remet l'ancienne version ; l'ancienne est gardée (10).
 */
class Httpd
{
    /** 48 Ko au plus par site (le serveur refuse au-delà). */
    public const TAILLE_MAX = 49152;

    /** Services internes du serveur : jamais derrière un site (mêmes règles que wintg-reglages). */
    private const INTERNES = '/(?:localhost|127\.0\.0\.1|\[::1\]|0\.0\.0\.0)?:(?:2019|7801|3306|6379|8080|6060|65529)\b/';

    public static function etat(): ?array
    {
        $f = (string) config('panneau.httpd.etat');
        if (! is_readable($f)) {
            return null;
        }
        $d = json_decode((string) @file_get_contents($f), true);

        return is_array($d) && isset($d['sites']) ? $d : null;
    }

    public static function sites(?array $etat = null): array
    {
        return array_values(array_filter(($etat ?? self::etat())['sites'] ?? [], 'is_array'));
    }

    public static function site(string $nom, ?array $etat = null): ?array
    {
        foreach (self::sites($etat) as $s) {
            if (($s['site'] ?? null) === $nom) {
                return $s;
            }
        }

        return null;
    }

    /** Le certificat qui finit le plus tôt parmi les domaines du site : [date, jours restants] ou null. */
    public static function certificat(array $site): ?array
    {
        $fins = array_filter($site['certificats'] ?? []);
        if (! $fins) {
            return null;
        }
        $fin = Carbon::parse(min($fins));

        return [$fin, (int) floor(now()->diffInDays($fin, false))];
    }

    /** Les règles en plus de Caddy (refus affichés tout de suite, le serveur vérifie de nouveau). */
    public static function gardes(string $contenu): array
    {
        $refus = [];
        foreach (preg_split('/\R/', $contenu) as $i => $l) {
            $s = trim($l);
            if ($s === '' || str_starts_with($s, '#')) {
                continue;
            }
            $n = $i + 1;
            if (preg_match('/^root(\s|$)/', $s)) {
                $mots = preg_split('/\s+/', $s);
                $chemin = end($mots);
                if (! str_starts_with($chemin, '/srv/sites/') || str_contains($chemin, '..') || str_contains($chemin, '{')) {
                    $refus[] = "ligne $n : le dossier d’un site doit être dans /srv/sites/";
                }
            }
            if (preg_match('/^import\s+(\S+)/', $s, $m) && ! preg_match('/^[a-z0-9_-]+$/', $m[1])) {
                $refus[] = "ligne $n : seulement les blocs communs (import commun, import laravel…)";
            }
            if (preg_match(self::INTERNES, $s)) {
                $refus[] = "ligne $n : un service interne du serveur ne peut pas être ouvert sur un site";
            }
        }
        if (! preg_match('/^[^\s#{(][^{\n]*\{[ \t]*\r?$/m', $contenu)) {
            $refus[] = 'aucun bloc de site (« domaine.com { … } »)';
        }

        return array_slice($refus, 0, 5);
    }

    /** « 1,4 Ko » */
    public static function taille(int $octets): string
    {
        return $octets < 1024 ? $octets.' o' : str_replace('.', ',', (string) round($octets / 1024, 1)).' Ko';
    }
}
