<?php

namespace App\Support;

use App\Models\Reglage;
use Illuminate\Support\Facades\Cache;

/**
 * Serveurs de noms : ceux qui gardent la zone DNS des domaines. Les nôtres (ns1/ns2.wintg.org, PowerDNS ici, voir Pdns)
 * et ceux de Hostinger déclarés pour chaque domaine chez Hostinger (le bureau d'enregistrement).
 */
class ServeursNoms
{
    /**
     * Chez Hostinger, chaque domaine n'est connu que de SA paire de serveurs (atlas/hyperion, horizon/orbit, ns1/ns2…) :
     * la paire vue chez Hostinger est gardée (réglage « ns.hostinger.<domaine> ») pour pouvoir la remettre plus tard.
     */
    private const MEMOIRE = 'ns.hostinger.';

    /** Pour les tests : remplace l'interrogation réelle d'un serveur DNS (serveur, domaine) => ?bool. */
    public static ?\Closure $sonde = null;

    /** Nos serveurs de noms (sans point final). */
    public static function notres(): array
    {
        return array_map(fn ($s) => strtolower(rtrim($s, '.')), (array) config('panneau.dns.serveurs'));
    }

    /** Le domaine qui porte nos serveurs de noms (wintg.org) : sa zone sert à vérifier qu'ils répondent. */
    public static function domaineDesNotres(): string
    {
        return explode('.', self::notres()[0] ?? 'ns1.wintg.org', 2)[1];
    }

    public static function estNotre(string $serveur): bool
    {
        return in_array(strtolower(rtrim($serveur, '.')), self::notres(), true);
    }

    /** [domaine => fiche Hostinger] de tous les domaines, lues en même temps et gardées 10 min. */
    public static function fiches(): array
    {
        if (is_array($c = Cache::get('ns-fiches'))) {
            return $c;
        }
        $domaines = collect(Dns::domaines() ?? [])->pluck('domaine')->all();
        $fiches = array_filter(Hostinger::ensemble(array_combine($domaines, array_map(fn ($d) => '/api/domains/v1/portfolio/'.$d, $domaines)) ?: []));
        if ($fiches) {
            Cache::put('ns-fiches', $fiches, 600);
        }

        return $fiches;
    }

    /** La fiche Hostinger d'un seul domaine (celle de la liste si elle est déjà lue). */
    public static function fiche(string $domaine): ?array
    {
        if (is_array($f = (Cache::get('ns-fiches') ?? [])[$domaine] ?? null)) {
            return $f;
        }

        return Cache::remember('ns-fiche-'.$domaine, 600, function () use ($domaine) {
            $r = Hostinger::client()?->get('/api/domains/v1/portfolio/'.$domaine);

            return $r && $r->successful() ? (array) $r->json() : null;
        });
    }

    /** Les serveurs de noms déclarés pour ce domaine chez Hostinger (la paire Hostinger est retenue au passage). */
    public static function declares(string $domaine, ?array $fiche = null): array
    {
        $f = $fiche ?? self::fiche($domaine);
        $ns = $f ? array_values(array_filter(array_map(fn ($x) => strtolower(rtrim(trim((string) $x), '.')), (array) ($f['name_servers'] ?? [])))) : [];
        if ($ns && self::fournisseur($ns) === 'Hostinger' && self::paireHostinger($domaine) !== $ns) {
            Reglage::updateOrCreate(['cle' => self::MEMOIRE.$domaine], ['valeur' => json_encode($ns)]);
        }

        return $ns;
    }

    /** Une ligne par domaine : serveurs de noms déclarés, verrou. */
    public static function liste(): array
    {
        $fiches = self::fiches();

        return collect(Dns::domaines() ?? [])->map(fn ($d) => [
            'domaine' => $d['domaine'],
            'lu' => isset($fiches[$d['domaine']]),
            'serveurs' => isset($fiches[$d['domaine']]) ? self::declares($d['domaine'], $fiches[$d['domaine']]) : [],
            'verrouille' => (bool) ($fiches[$d['domaine']]['is_locked'] ?? false),
        ])->all();
    }

    /**
     * Une ligne par serveur de noms : les nôtres d'abord, puis ceux qu'utilisent les domaines. Adresses vues par tout le
     * monde, état (chacun est interrogé sur une zone qu'il garde) et domaines qui s'en servent. Gardé 5 min.
     */
    public static function serveurs(): ?array
    {
        if (Dns::domaines() === null) {
            return null;
        }

        // Affichés sans attendre : recalculés après l'affichage s'ils ont plus de 5 min (et par panneau:prechauffer)
        return Memoire::lire('ns-serveurs', 300, fn () => self::calculerServeurs());
    }

    public static function calculerServeurs(): array
    {
        return (function () {
            $par = [];
            foreach (self::liste() as $d) {
                foreach ($d['serveurs'] as $s) {
                    $par[$s][] = $d['domaine'];
                }
            }
            $ici = (string) config('serveurs.nouveau.ip');
            Adresses::resoutTous(array_merge(self::notres(), array_keys($par)));
            $lignes = [];
            $questions = [];
            foreach (array_unique(array_merge(self::notres(), array_keys($par))) as $s) {
                $notre = self::estNotre($s);
                $ip4 = Adresses::resout($s, 4);
                $lignes[$s] = ['nom' => $s, 'notre' => $notre, 'fournisseur' => $notre ? 'Wintg' : self::fournisseur([$s]),
                    'domaines' => $par[$s] ?? [], 'ip4' => $ip4, 'ip6' => Adresses::resout($s, 6),
                    'publie' => ! $notre || in_array($ici, $ip4, true)];
                // Les nôtres : interrogés directement sur l'adresse du serveur (même avant que leur nom soit publié)
                $questions[$s] = [$s, $notre ? $ici : ($ip4[0] ?? null), $notre ? self::domaineDesNotres() : ($par[$s][0] ?? null)];
            }
            foreach (self::sonder($questions) as $s => $etat) {
                $lignes[$s]['etat'] = $etat;
            }

            return collect($lignes)->sortBy(fn ($l) => [$l['notre'] ? 0 : 1, -count($l['domaines']), $l['nom']])->values()->all();
        })();
    }

    /** La paire de serveurs Hostinger de ce domaine, vue la dernière fois qu'il était chez Hostinger ([] si jamais vue). */
    public static function paireHostinger(string $domaine): array
    {
        $v = Reglage::where('cle', self::MEMOIRE.$domaine)->value('valeur');

        return $v ? (array) json_decode($v, true) : [];
    }

    /** Le serveur connaît-il la zone du domaine ? oui / non / null = injoignable (deux essais). */
    public static function connaitZone(string $serveur, string $domaine): ?bool
    {
        $ip = Adresses::resout($serveur, 4)[0] ?? null;
        for ($essai = 0; $essai < 2; $essai++) {
            $r = self::sonder(['q' => [$serveur, $ip, $domaine]], 3)['q'];
            if ($r !== null) {
                return $r;
            }
        }

        return null;
    }

    /**
     * Interroge plusieurs serveurs EN MÊME TEMPS : à chacun le SOA d'un domaine (UDP, sans récursion).
     * [clé => [serveur, ip, domaine]] => [clé => true (réponse faisant autorité) | false (ne garde pas la zone) | null (injoignable)].
     */
    public static function sonder(array $questions, float $delai = 2.5): array
    {
        if (self::$sonde) {
            $res = [];
            foreach ($questions as $k => [$s, , $d]) {
                $res[$k] = $d ? (self::$sonde)($s, $d) : null;
            }

            return $res;
        }

        return array_map(fn ($r) => $r === null ? null : self::faitAutorite($r), self::interroger($questions, $delai));
    }

    /** Réponse « faisant autorité », sans erreur et avec au moins une réponse : le serveur garde la zone. */
    public static function faitAutorite(string $r): bool
    {
        $h = unpack('nid/nflags/nqd/nan', substr($r, 0, 8));

        return ($h['flags'] & 0x0400) !== 0 && ($h['flags'] & 0x000F) === 0 && $h['an'] > 0;
    }

    /** Le numéro de série du SOA dans une réponse (null s'il n'y en a pas). */
    public static function serie(string $r): ?int
    {
        if (strlen($r) < 12) {
            return null;
        }
        $h = unpack('nid/nflags/nqd/nan', substr($r, 0, 8));
        if (($h['flags'] & 0x000F) !== 0) {
            return null;
        }
        $sauter = function (int $i) use ($r): int {
            while ($i < strlen($r)) {
                $l = ord($r[$i]);
                if ($l === 0) {
                    return $i + 1;
                }
                if (($l & 0xC0) === 0xC0) {
                    return $i + 2;
                }
                $i += $l + 1;
            }

            return $i;
        };
        $i = 12;
        for ($q = 0; $q < $h['qd']; $q++) {
            $i = $sauter($i) + 4;
        }
        for ($a = 0; $a < $h['an']; $a++) {
            $i = $sauter($i);
            if ($i + 10 > strlen($r)) {
                return null;
            }
            $t = unpack('ntype/nclasse/Nttl/nlong', substr($r, $i, 10));
            $i += 10;
            if ($t['type'] === 6 && $t['long'] >= 22 && $i + $t['long'] <= strlen($r)) {
                return unpack('N', substr($r, $i + $t['long'] - 20, 4))[1];
            }
            $i += $t['long'];
        }

        return null;
    }

    /**
     * Pose plusieurs questions SOA EN MÊME TEMPS (UDP, sans récursion) : [clé => [serveur, ip, domaine]] =>
     * [clé => réponse brute, ou null si pas de réponse].
     */
    public static function interroger(array $questions, float $delai = 2.5): array
    {
        $res = array_fill_keys(array_keys($questions), null);
        $ouverts = [];
        $ids = [];
        foreach ($questions as $k => [, $ip, $d]) {
            if (! $ip || ! $d) {
                continue;
            }
            $sock = @stream_socket_client('udp://'.(str_contains($ip, ':') ? '['.$ip.']' : $ip).':53', $no, $msg, 2);
            if (! $sock) {
                continue;
            }
            $ids[$k] = random_int(1, 65535);
            $q = pack('nnnnnn', $ids[$k], 0, 1, 0, 0, 0);
            foreach (explode('.', rtrim($d, '.')) as $l) {
                $q .= chr(strlen($l)).$l;
            }
            stream_set_blocking($sock, false);
            @fwrite($sock, $q."\0".pack('nn', 6, 1));
            $ouverts[$k] = $sock;
        }
        $fin = microtime(true) + $delai;
        while ($ouverts && ($reste = $fin - microtime(true)) > 0) {
            $lire = array_values($ouverts);
            $rien = null;
            $rien2 = null;
            if (! @stream_select($lire, $rien, $rien2, (int) $reste, (int) (fmod($reste, 1) * 1e6))) {
                break;
            }
            foreach ($lire as $sock) {
                $k = array_search($sock, $ouverts, true);
                $r = (string) @fread($sock, 2048);
                if (strlen($r) >= 12) {
                    $h = unpack('nid/nflags/nqd/nan', substr($r, 0, 8));
                    if ($h['id'] !== $ids[$k]) {
                        continue;
                    }
                    $res[$k] = $r;
                }
                fclose($sock);
                unset($ouverts[$k]);
            }
        }
        foreach ($ouverts as $sock) {
            fclose($sock);
        }

        return $res;
    }

    public static function fournisseur(array $ns): string
    {
        if ($ns === []) {
            return '?';
        }
        if (collect($ns)->every(fn ($s) => self::estNotre($s))) {
            return 'Wintg';
        }
        foreach (['Hostinger' => '.dns-parking.com', 'Cloudflare' => '.ns.cloudflare.com'] as $nom => $fin) {
            if (collect($ns)->every(fn ($s) => str_ends_with($s, $fin))) {
                return $nom;
            }
        }

        return 'Autre';
    }

    /** Remplace les serveurs de noms du domaine chez Hostinger. Renvoie null si tout va bien, sinon le message d'erreur. */
    public static function changer(string $domaine, array $serveurs): ?string
    {
        $corps = [];
        foreach (array_values($serveurs) as $i => $s) {
            $corps['ns'.($i + 1)] = $s;
        }
        $r = Hostinger::client()?->put('/api/domains/v1/portfolio/'.$domaine.'/nameservers', $corps);
        foreach (['ns-fiches', 'ns-fiche-'.$domaine, 'ns-serveurs', 'dns-ns-'.$domaine] as $c) {
            Cache::forget($c);
        }
        if (! $r) {
            return 'Jeton Hostinger absent (volet Claude > Connecteurs).';
        }

        return $r->successful() ? null : Dns::message($r->json(), $r->status());
    }
}
