<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * La page « Adresses IP » : les adresses du serveur (et leur nom inverse chez Hostinger), les adresses bloquées
 * (CrowdSec, protection SSH) et les adresses de confiance (jamais bloquées). wintg-reglages (root) écrit donnees/ip.json
 * et fait les blocages ; le nom inverse se change par l'API Hostinger (jeton du volet Claude).
 */
class Adresses
{
    public const DUREES = ['1h' => '1 h', '4h' => '4 h', '24h' => '1 jour', '168h' => '1 sem.'];

    public static ?string $erreur = null;

    public static function etat(): ?array
    {
        $f = (string) config('panneau.ip.etat');
        if (! is_readable($f)) {
            return null;
        }
        $d = json_decode((string) @file_get_contents($f), true);

        return is_array($d) && isset($d['serveur']) ? $d : null;
    }

    /**
     * Relit l'état sur le serveur s'il a plus d'une minute (la liste des blocages bouge vite). La page n'attend la
     * relecture que s'il n'y a pas d'état ou s'il a plus de 10 min ; sinon elle s'affiche tout de suite et l'état frais
     * sera là à la prochaine page.
     */
    public static function rafraichir(?array $etat, \App\Models\User $par): ?array
    {
        $age = $etat ? abs(now()->diffInSeconds(\Illuminate\Support\Carbon::parse($etat['date']))) : null;
        if ($age !== null && $age < 60) {
            return $etat;
        }
        if (! Reglages::deposer(['ip' => ['action' => 'lire']], $par)) {
            return $etat;
        }
        if ($age !== null && $age < 600) {
            return $etat;
        }
        $avant = $etat['date'] ?? null;
        $fin = microtime(true) + (float) config('panneau.ip.attente', 6);
        while (microtime(true) < $fin) {
            usleep(250000);
            clearstatcache();
            $nouveau = self::etat();
            if ($nouveau && ($nouveau['date'] ?? null) !== $avant) {
                return $nouveau;
            }
        }

        return $etat;
    }

    /** Les adresses du serveur chez Hostinger : [adresse => [id, nom inverse]] (gardées 5 min). */
    public static function hostinger(): array
    {
        return Memoire::lire('ip-hostinger', 300, fn () => self::lireHostinger()) ?? [];
    }

    public static function lireHostinger(): ?array
    {
        $id = (int) config('serveurs.nouveau.id');
        $r = Hostinger::client()?->get("/api/vps/v1/virtual-machines/$id");
        if (! $r || ! $r->successful()) {
            return null;
        }
        $out = [];
        foreach (array_merge((array) $r->json('ipv4'), (array) $r->json('ipv6')) as $ip) {
            if (! empty($ip['address'])) {
                $out[strtolower($ip['address'])] = ['id' => (int) ($ip['id'] ?? 0), 'ptr' => $ip['ptr'] ?? null];
            }
        }
        return $out;
    }

    /** Change le nom inverse d'une adresse (Hostinger). Renvoie null si tout va bien, sinon le message d'erreur. */
    public static function changerNomInverse(int $idAdresse, string $nom): ?string
    {
        $id = (int) config('serveurs.nouveau.id');
        $r = Hostinger::client()?->post("/api/vps/v1/virtual-machines/$id/ptr/$idAdresse", ['domain' => $nom]);
        Cache::forget('ip-hostinger');
        if (! $r) {
            return 'Jeton Hostinger absent (volet Claude > Connecteurs).';
        }

        if ($r->successful()) {
            return null;
        }
        // Hostinger ne change par son API que le nom inverse de l'IPv4 (VPS:2004 pour l'IPv6)
        if (str_contains((string) $r->body(), 'VPS:2004')) {
            return 'Hostinger ne permet de changer ce nom inverse que dans hPanel (pas par son API).';
        }

        return Dns::message($r->json(), $r->status());
    }

    /** Les adresses (A ou AAAA) d'un nom, gardées 5 min. */
    public static function resout(string $nom, int $version): array
    {
        return Cache::remember('ip-resout-'.$version.'-'.$nom, 300, function () use ($nom, $version) {
            // Résolveur public : le serveur, lui, lit son /etc/hosts (où son ancien nom pointe vers 127.0.1.1)
            try {
                $r = \Illuminate\Support\Facades\Http::withHeaders(['Accept' => 'application/dns-json'])->timeout(4)
                    ->get('https://cloudflare-dns.com/dns-query', ['name' => $nom, 'type' => $version === 6 ? 'AAAA' : 'A']);
                if ($r->successful()) {
                    return collect($r->json('Answer') ?? [])->where('type', $version === 6 ? 28 : 1)
                        ->map(fn ($x) => strtolower((string) ($x['data'] ?? '')))->filter()->values()->all();
                }
            } catch (\Throwable) {
            }
            $recs = @dns_get_record($nom, $version === 6 ? DNS_AAAA : DNS_A) ?: [];

            return collect($recs)->map(fn ($r) => strtolower((string) ($r[$version === 6 ? 'ipv6' : 'ip'] ?? '')))->filter()->values()->all();
        });
    }

    /** Plusieurs noms d'un coup (A et AAAA, toutes les questions en même temps) : remplit le même cache que resout(). */
    public static function resoutTous(array $noms): void
    {
        $manque = [];
        foreach (array_unique($noms) as $n) {
            foreach ([4, 6] as $v) {
                if (! Cache::has('ip-resout-'.$v.'-'.$n)) {
                    $manque[$v.'-'.$n] = [$n, $v];
                }
            }
        }
        if (! $manque) {
            return;
        }
        try {
            $reponses = \Illuminate\Support\Facades\Http::pool(fn ($pool) => collect($manque)->map(fn ($q, $k) => $pool->as($k)
                ->withHeaders(['Accept' => 'application/dns-json'])->timeout(4)
                ->get('https://cloudflare-dns.com/dns-query', ['name' => $q[0], 'type' => $q[1] === 6 ? 'AAAA' : 'A']))->values()->all());
        } catch (\Throwable) {
            return;
        }
        foreach ($manque as $k => [$n, $v]) {
            $r = $reponses[$k] ?? null;
            if ($r instanceof \Illuminate\Http\Client\Response && $r->successful()) {
                Cache::put('ip-resout-'.$v.'-'.$n, collect($r->json('Answer') ?? [])->where('type', $v === 6 ? 28 : 1)
                    ->map(fn ($x) => strtolower((string) ($x['data'] ?? '')))->filter()->values()->all(), 300);
            }
        }
    }

    /** Les domaines du compte Hostinger qui pointent vers cette adresse. */
    public static function domainesSur(string $adresse, int $version): array
    {
        if ($version === 6) {
            self::resoutTous(collect(Dns::domaines() ?? [])->pluck('domaine')->all()); // toutes les questions en même temps
        }

        return collect(Dns::domaines() ?? [])->pluck('domaine')
            ->filter(fn ($d) => in_array(strtolower($adresse), $version === 6 ? self::resout($d, 6) : Dns::adresses($d), true))->values()->all();
    }

    /**
     * Une adresse IP ou une plage pas trop large (/16 au plus en IPv4, /32 en IPv6), écrite proprement ; null sinon.
     * $publique : refuse les adresses privées ou réservées (rien à bloquer).
     */
    public static function normaliser(string $texte, bool $publique = false): ?string
    {
        $t = strtolower(trim($texte));
        $prefixe = null;
        if (str_contains($t, '/')) {
            [$t, $p] = explode('/', $t, 2);
            if (! ctype_digit($p)) {
                return null;
            }
            $prefixe = (int) $p;
        }
        $drapeaux = $publique ? FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE : 0;
        if (! filter_var($t, FILTER_VALIDATE_IP, $drapeaux)) {
            return null;
        }
        $v6 = str_contains($t, ':');
        $t = inet_ntop(inet_pton($t));
        if ($prefixe === null || $prefixe === ($v6 ? 128 : 32)) {
            return $t;
        }

        return $prefixe >= ($v6 ? 32 : 16) && $prefixe <= ($v6 ? 128 : 32) ? $t.'/'.$prefixe : null;
    }

    /** « crowdsecurity/http-probing » devient « fouille de pages » ; les autres restent lisibles. */
    public static function motif(string $m): string
    {
        $noms = [
            'http-probing' => 'fouille de pages', 'http-sensitive-files' => 'recherche de fichiers sensibles',
            'http-cve-probing' => 'recherche de failles connues', 'http-bad-user-agent' => 'robot malveillant',
            'http-crawl-non_statics' => 'aspiration du site', 'ssh-bf' => 'mots de passe SSH essayés', 'ssh-slow-bf' => 'mots de passe SSH essayés',
            'http-backdoors-attempts' => 'recherche de portes dérobées', 'http-path-traversal-probing' => 'tentative de lecture de fichiers',
            'http-sqli-probing' => 'tentative d’injection SQL', 'http-xss-probing' => 'tentative XSS', 'http-admin-interface-probing' => 'recherche de pages d’administration',
        ];
        $court = preg_replace('#^[a-z0-9_-]+/#', '', $m);

        return $noms[$court] ?? $m;
    }
}
