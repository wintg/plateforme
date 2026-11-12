<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Le lien entre une page du panneau et son module root (serveur/modules/<nom>.py, voir docs/MODULES.md).
 * Le panneau ne lance aucune commande : il dépose une demande {"<cle>": {...}} que wintg-reglages vérifie et applique ;
 * l'état du module est lu dans donnees/<cle>.json, une action longue dans donnees/taches/<cle>.json (repris dans l'état).
 */
class Module
{
    /** Le dossier des fichiers échangés avec le serveur (celui de reglages.json). */
    public static function dossier(): string
    {
        return dirname((string) config('panneau.reglages.etat'));
    }

    public static function etat(string $cle): ?array
    {
        $f = self::dossier().'/'.$cle.'.json';
        if (! preg_match('/^[a-z][a-z0-9_]{1,40}$/', $cle) || ! is_readable($f)) {
            return null;
        }
        $d = json_decode((string) @file_get_contents($f), true);

        return is_array($d) ? $d : null;
    }

    /** Âge de l'état en secondes (null s'il n'y en a pas). */
    public static function age(?array $etat): ?int
    {
        return $etat && ! empty($etat['date']) ? (int) abs(now()->diffInSeconds(Carbon::parse($etat['date']))) : null;
    }

    /**
     * L'état, relu s'il a plus de $age secondes : la page s'affiche tout de suite avec l'ancien (le nouveau sera là à la
     * prochaine visite) ; on n'attend que s'il n'y a encore rien (quelques secondes au plus).
     */
    public static function rafraichir(string $cle, User $par, int $age = 300): ?array
    {
        $etat = self::etat($cle);
        $a = self::age($etat);
        if (($a !== null && $a < $age) || ! Reglages::deposer([$cle => ['action' => 'lire']], $par) || $etat) {
            return $etat;
        }
        $fin = microtime(true) + (float) config('panneau.modules.lecture', 8);
        while (microtime(true) < $fin) {
            usleep(250000);
            clearstatcache();
            if ($nouveau = self::etat($cle)) {
                return $nouveau;
            }
        }

        return null;
    }

    /**
     * Demande au serveur et attend sa réponse : [ok, message]. ok = null : pas de réponse à temps (elle suit son cours).
     * $attente : secondes (par défaut celle des réglages, 25 s) ; jamais plus de 100 s (PHP coupe une page à 120 s).
     */
    public static function demander(string $cle, array $d, User $par, ?float $attente = null): array
    {
        $id = Reglages::deposer([$cle => $d], $par);
        if (! $id) {
            return [false, 'Le panneau n’a pas pu déposer la demande au serveur.'];
        }
        $base = (float) config('panneau.reglages.attente', 25);
        $r = Reglages::attendre($id, $base > 0 ? min(100, max($attente ?? $base, $base)) : 0);
        if (! $r) {
            return [null, 'Demande envoyée : le serveur la termine dans un instant.'];
        }

        return [(bool) ($r['ok'] ?? false), implode(' ', (array) ($r['messages'] ?? []))];
    }

    /** Action longue (déclarée dans LONGUES du module) : déposée sans attendre ; la page suit la tâche. */
    public static function lancer(string $cle, array $d, User $par): bool
    {
        return (bool) Reglages::deposer([$cle => $d], $par);
    }

    /** L'action longue en cours ou la dernière (null s'il n'y en a pas). */
    public static function tache(?array $etat): ?array
    {
        return is_array($etat['tache'] ?? null) ? $etat['tache'] : null;
    }

    /** Une action longue est-elle en cours ? (au-delà de 25 min, elle est considérée comme finie : le service s'arrête à 20 min) */
    public static function enCours(?array $etat): bool
    {
        $t = self::tache($etat);

        return $t && ($t['etat'] ?? '') === 'en_cours' && ! empty($t['debut']) && abs(now()->diffInMinutes(Carbon::parse($t['debut']))) < 25;
    }
}
