<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Pages « Certificats SSL » (sites), « Certificat TLS du serveur » et « security.txt ». Le panneau ne touche à rien :
 * il dépose des demandes {"ssl": {action}} que wintg-reglages (root) vérifie et applique ; l'état est lu dans
 * donnees/ssl.json (certificats de Caddy, Postfix, essais de connexion, security.txt).
 */
class Ssl
{
    public static function etat(): ?array
    {
        $f = (string) config('panneau.ssl.etat');
        if (! is_readable($f)) {
            return null;
        }
        $d = json_decode((string) @file_get_contents($f), true);

        return is_array($d) && isset($d['certificats']) ? $d : null;
    }

    /** Relit l'état s'il a plus de 5 min, sans attendre (sauf s'il n'y en a pas encore). */
    public static function rafraichir(?array $etat, User $par): ?array
    {
        $age = $etat ? abs(now()->diffInSeconds(Carbon::parse($etat['date']))) : null;
        if (($age !== null && $age < 300) || ! Reglages::deposer(['ssl' => ['action' => 'lire']], $par) || $etat) {
            return $etat;
        }
        $fin = microtime(true) + (float) config('panneau.ssl.lecture', 8);
        while (microtime(true) < $fin) {
            usleep(250000);
            clearstatcache();
            if ($nouveau = self::etat()) {
                return $nouveau;
            }
        }

        return null;
    }

    /** Demande au serveur et attend sa réponse : [ok, message] (ok = null : pas de réponse à temps, la demande suit son cours). */
    public static function demander(array $ssl, User $par, ?float $attente = null): array
    {
        $id = Reglages::deposer(['ssl' => $ssl], $par);
        if (! $id) {
            return [false, 'Le panneau n’a pas pu déposer la demande au serveur.'];
        }
        // Une action longue (renouveler, nom du serveur) attend plus ; jamais quand l'attente est coupée (tests)
        $base = (float) config('panneau.ssl.attente', 25);
        $r = Reglages::attendre($id, $base > 0 ? max($attente ?? $base, $base) : 0);
        if (! $r) {
            return [null, 'Demande envoyée : le serveur la termine dans un instant.'];
        }

        return [(bool) ($r['ok'] ?? false), implode(' ', (array) ($r['messages'] ?? []))];
    }

    /** Couleur d'un certificat selon les jours qui restent. */
    public static function etatJours(int $jours): string
    {
        return $jours < 0 ? 'expire' : ($jours < 15 ? 'bientot' : 'ok');
    }

    /** Auto-signé (personne ne s'en porte garant) ? */
    public static function autoSigne(?array $c): bool
    {
        return $c && ($c['autorite'] === $c['sujet'] || str_contains(strtolower($c['emetteur'] ?? ''), 'snakeoil'));
    }

    // ------------------------------------------------------------------ security.txt

    /**
     * Le rapport security.txt : pour chaque domaine du compte, https://<domaine>/.well-known/security.txt est lu
     * (toutes les questions en même temps) : servi ? contact ? date d'expiration ? Affiché sans attendre (Memoire, 10 min).
     */
    public static function rapport(): array
    {
        return Memoire::lire('securite-txt-rapport', 600, fn () => self::lireRapport()) ?? [];
    }

    public static function lireRapport(): ?array
    {
        $domaines = collect(Dns::domaines() ?? [])->pluck('domaine')->all();
        if (! $domaines) {
            return null;
        }
        try {
            $reponses = Http::pool(fn ($p) => array_map(fn ($d) => $p->as($d)->timeout(6)->withoutRedirecting()
                ->get('https://'.$d.'/.well-known/security.txt'), $domaines));
        } catch (\Throwable) {
            return null;
        }
        $ici = [config('serveurs.nouveau.ip')];
        $lignes = [];
        foreach ($domaines as $d) {
            $r = $reponses[$d] ?? null;
            $ok = $r instanceof \Illuminate\Http\Client\Response && $r->status() === 200 && str_contains((string) $r->body(), 'Contact:');
            $expire = $ok && preg_match('/^Expires:\s*(\S+)/mi', $r->body(), $m) ? Carbon::parse($m[1]) : null;
            $lignes[] = [
                'domaine' => $d,
                'ici' => in_array($ici[0], Dns::adresses($d), true),
                'code' => $r instanceof \Illuminate\Http\Client\Response ? $r->status() : null,
                'present' => $ok,
                'contact' => $ok && preg_match('/^Contact:\s*(\S+)/mi', $r->body(), $m2) ? $m2[1] : null,
                'expire' => $expire?->toIso8601String(),
                'jours' => $expire ? (int) floor(now()->diffInDays($expire, false)) : null,
            ];
        }

        return $lignes;
    }
}
