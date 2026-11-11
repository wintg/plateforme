<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Page « Configuration PHP » : versions (installer, mettre à jour, retirer), réglages communs (wintg.ini de chaque
 * version), extensions et réserves PHP-FPM des sites. Le panneau ne lance rien : il dépose une demande {"php": …} que
 * wintg-reglages (root) vérifie et applique ; l'état est lu dans donnees/php.json.
 */
class Php
{
    /** [clé => [type, min, max, libellé, unité, aide]] : mêmes clés et bornes que wintg-reglages (INI_PHP, INI_WEB). */
    public const INI = [
        'memory_limit' => ['mo', 64, 4096, 'Mémoire d’une page', 'Mo', null],
        'max_execution_time' => ['entier', 10, 600, 'Durée maximale d’une page', 's', 'Sites seulement : la ligne de commande n’a pas de limite.'],
        'upload_max_filesize' => ['mo', 2, 1024, 'Taille d’un fichier envoyé', 'Mo', null],
        'post_max_size' => ['mo', 2, 1024, 'Taille d’un formulaire', 'Mo', 'Au moins la taille d’un fichier.'],
        'max_file_uploads' => ['entier', 1, 200, 'Fichiers par envoi', null, null],
        'max_input_time' => ['entier', 10, 600, 'Durée pour recevoir un envoi', 's', null],
        'max_input_vars' => ['entier', 1000, 100000, 'Champs d’un formulaire', null, null],
        'session.gc_maxlifetime' => ['entier', 600, 604800, 'Session inactive gardée', 's', null],
        'display_errors' => ['interrupteur', 0, 1, 'Montrer les erreurs aux visiteurs', null, 'Non en production : les erreurs vont dans les journaux.'],
        'session.upload_progress.enabled' => ['interrupteur', 0, 1, 'Suivi des envois', null, 'Faille CVE-2026-115560 : laisser sur Non jusqu’à la version corrigée.'],
        'opcache.enable' => ['interrupteur', 0, 1, 'OPcache (PHP plus rapide)', null, null],
        'opcache.memory_consumption' => ['entier', 64, 2048, 'Mémoire d’OPcache', 'Mo', null],
        'opcache.validate_timestamps' => ['interrupteur', 0, 1, 'Voir les fichiers modifiés', null, 'Non = plus rapide, mais il faut recharger PHP après chaque mise en ligne.'],
        'opcache.revalidate_freq' => ['entier', 0, 300, 'Vérifier les fichiers toutes les', 's', null],
        'opcache.jit' => ['choix', ['off' => 'Coupé', 'tracing' => 'Tracing', 'function' => 'Function'], null, 'JIT', null, 'Tracing est le plus rapide.'],
    ];

    /** Groupes de la page : [titre, icône, clés]. */
    public const GROUPES = [
        ['Limites', 'adjustments-horizontal', ['memory_limit', 'max_execution_time', 'upload_max_filesize', 'post_max_size', 'max_file_uploads', 'max_input_time', 'max_input_vars', 'session.gc_maxlifetime']],
        ['Sécurité', 'shield-check', ['display_errors', 'session.upload_progress.enabled']],
        ['OPcache', 'bolt', ['opcache.enable', 'opcache.memory_consumption', 'opcache.validate_timestamps', 'opcache.revalidate_freq', 'opcache.jit']],
    ];

    public const ACTIONS = ['installer' => 'installer', 'mettre-a-jour' => 'mettre_a_jour', 'retirer' => 'retirer'];

    /** Les deux php.ini de chaque version. */
    public const SAPIS = ['fpm' => 'Sites', 'cli' => 'Ligne de commande'];

    public const TAILLE_MAX = 300000;

    /** Un php.ini : chemin, taille, date, clés imposées par les réglages, versions précédentes, contenu (copie lisible). */
    public static function fichier(?array $etat, string $version, string $sapi): ?array
    {
        $f = $etat['versions'][$version]['fichiers'][$sapi] ?? null;
        if (! is_array($f)) {
            return null;
        }
        $copie = dirname((string) config('panneau.php.etat')).'/php-ini/'.$version.'-'.$sapi.'.ini';
        $f['contenu'] = is_readable($copie) ? (string) file_get_contents($copie) : null;

        return $f['contenu'] === null ? null : $f;
    }

    public static function etat(): ?array
    {
        $f = (string) config('panneau.php.etat');
        if (! is_readable($f)) {
            return null;
        }
        $d = json_decode((string) @file_get_contents($f), true);

        return is_array($d) && isset($d['versions']) ? $d : null;
    }

    /** Relit l'état s'il a plus de 5 min, sans attendre (sauf s'il n'y en a pas encore). */
    public static function rafraichir(?array $etat, User $par): ?array
    {
        $age = $etat ? abs(now()->diffInSeconds(Carbon::parse($etat['date']))) : null;
        if (($age !== null && $age < 300) || ! Reglages::deposer(['php' => ['action' => 'lire']], $par) || $etat) {
            return $etat;
        }
        $fin = microtime(true) + (float) config('panneau.php.lecture', 8);
        while (microtime(true) < $fin) {
            usleep(250000);
            clearstatcache();
            if ($nouveau = self::etat()) {
                return $nouveau;
            }
        }

        return null;
    }

    /** Une action longue est-elle en cours (installation, mise à jour…) ? */
    public static function enCours(?array $etat): bool
    {
        $t = $etat['tache'] ?? null;

        // Au-delà de 25 min, la tâche est considérée comme finie (le service root s'arrête à 20 min)
        return is_array($t) && ($t['etat'] ?? '') === 'en_cours' && abs(now()->diffInMinutes(Carbon::parse($t['debut']))) < 25;
    }

    /** Les dernières versions publiées par php.net, par branche : ['8.4' => '8.4.27', …] (gardées 6 h, préparées d'avance). */
    public static function dernieres(): array
    {
        return Memoire::lire('php-net', 21600, fn () => self::lirePhpNet()) ?? [];
    }

    public static function lirePhpNet(): ?array
    {
        try {
            $r = Http::timeout(8)->acceptJson()->get('https://www.php.net/releases/index.php', ['json' => 1, 'max' => 30, 'version' => 8]);
        } catch (\Throwable) {
            return null;
        }
        if (! $r->successful() || ! is_array($r->json())) {
            return null;
        }
        $par = [];
        foreach (array_keys($r->json()) as $v) {
            if (preg_match('/^(\d+\.\d+)\.\d+$/', (string) $v, $m) && (! isset($par[$m[1]]) || version_compare($v, $par[$m[1]], '>'))) {
                $par[$m[1]] = (string) $v;
            }
        }

        return $par ?: null;
    }

    /** À jour ? 'a_jour', 'maj' (paquet plus récent disponible), 'annoncee' (php.net plus récent, paquet pas encore là). */
    public static function verdict(array $v, ?string $net): string
    {
        if (! empty($v['candidate']) && ! empty($v['version']) && version_compare($v['candidate'], $v['version'], '>')) {
            return 'maj';
        }
        if ($net && ! empty($v['version']) && version_compare($net, $v['version'], '>')) {
            return 'annoncee';
        }

        return 'a_jour';
    }

    /** Valeur affichée dans le formulaire à partir de la valeur lue (« 256M » -> 256, « On » -> 1). */
    public static function valeur(string $cle, ?string $brut): string|int|null
    {
        if ($brut === null) {
            return null;
        }

        return match (self::INI[$cle][0]) {
            'interrupteur' => in_array(strtolower($brut), ['on', '1', 'yes', 'true'], true) ? 1 : 0,
            'mo' => (int) round(match (strtoupper(substr($brut, -1))) {
                'G' => (float) $brut * 1024, 'K' => (float) $brut / 1024, 'M' => (float) $brut, default => (float) $brut / 1048576,
            }),
            'entier' => (int) $brut,
            default => $brut,
        };
    }
}
