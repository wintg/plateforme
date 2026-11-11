<?php

namespace App\Support;

use App\Models\Reglage;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Nos serveurs de noms (ns1/ns2.wintg.org) : PowerDNS sur ce serveur, installé par serveur/dns-serveur.sh.
 * Ses zones sont une COPIE de celles de Hostinger, qui restent les originaux (modifiées par Administration DNS) :
 * copie toutes les 15 min (panneau:dns-copie) et juste après chaque modification. Un domaine peut donc passer sur nos
 * serveurs à tout moment sans rien perdre. API locale 127.0.0.1:8081, clé PDNS_CLE dans le .env (jamais affichée).
 */
class Pdns
{
    /** Réglage qui garde le résultat de la dernière copie complète. */
    public const COPIE = 'dns.copie';

    public static function client(): ?PendingRequest
    {
        $cle = (string) config('panneau.dns.cle');
        if ($cle === '') {
            return null;
        }

        return Http::baseUrl(rtrim((string) config('panneau.dns.api'), '/').'/api/v1/servers/localhost')
            ->withHeaders(['X-API-Key' => $cle])->acceptJson()->timeout(8);
    }

    /** Nos serveurs de noms, avec le point final (comme dans une zone). */
    public static function nos(): array
    {
        return array_map(fn ($s) => rtrim($s, '.').'.', (array) config('panneau.dns.serveurs'));
    }

    /** PowerDNS répond-il, et quelles zones garde-t-il ? null s'il n'est pas installé ou ne répond pas. */
    public static function etat(): ?array
    {
        $c = self::client();
        if (! $c) {
            return null;
        }
        try {
            // Adresse complète : PowerDNS ne connaît pas « /localhost/ » avec la barre finale
            $s = $c->get(rtrim((string) config('panneau.dns.api'), '/').'/api/v1/servers/localhost');
            $z = $c->get('/zones');
        } catch (\Throwable) {
            return null;
        }
        if (! $s->successful() || ! $z->successful()) {
            return null;
        }

        return [
            'version' => (string) $s->json('version'),
            'zones' => collect((array) $z->json())->pluck('name')->map(fn ($n) => rtrim(strtolower((string) $n), '.'))->sort()->values()->all(),
        ];
    }

    /** [zone => numéro de série] de toutes nos zones ([] si PowerDNS ne répond pas). */
    public static function series(): array
    {
        try {
            $r = self::client()?->get('/zones');
        } catch (\Throwable) {
            return [];
        }
        if (! $r || ! $r->successful()) {
            return [];
        }

        return collect((array) $r->json())->mapWithKeys(fn ($z) => [rtrim(strtolower((string) $z['name']), '.') => (int) ($z['serial'] ?? 0)])->sortKeys()->all();
    }

    /** La dernière copie complète : ['le' => timestamp, 'zones' => n, 'erreurs' => [domaine => message]]. */
    public static function derniereCopie(): ?array
    {
        $v = Reglage::where('cle', self::COPIE)->value('valeur');

        return $v ? json_decode($v, true) : null;
    }

    /**
     * Ce que notre zone doit contenir : les enregistrements de Hostinger (sans les désactivés, ni SOA, ni NS de la racine),
     * plus nos serveurs comme NS de la racine. [« nom.|TYPE » => [name, type, ttl, records]], trié.
     */
    public static function voulu(string $domaine, array $lignes): array
    {
        $groupes = [];
        foreach ($lignes as $l) {
            $type = strtoupper($l['type']);
            $nom = strtolower(trim($l['nom'])) ?: '@';
            if ($l['desactive'] || $type === 'SOA' || ($type === 'NS' && $nom === '@')) {
                continue;
            }
            $complet = ($nom === '@' ? '' : $nom.'.').$domaine.'.';
            $cle = $complet.'|'.$type;
            $groupes[$cle] ??= ['name' => $complet, 'type' => $type, 'ttl' => (int) $l['ttl'], 'records' => []];
            $groupes[$cle]['records'][] = self::contenu($type, (string) $l['valeur'], $domaine);
        }
        $groupes[$domaine.'.|NS'] = ['name' => $domaine.'.', 'type' => 'NS', 'ttl' => 3600, 'records' => self::nos()];
        foreach ($groupes as &$g) {
            $g['records'] = array_values(array_unique($g['records']));
            sort($g['records']);
        }
        unset($g);
        ksort($groupes);

        return $groupes;
    }

    /** Une valeur de Hostinger écrite comme PowerDNS l'attend (noms d'hôtes avec point final, TXT en morceaux de 255). */
    public static function contenu(string $type, string $v, string $domaine): string
    {
        $v = trim($v);
        $hote = function (string $h) use ($domaine) {
            $h = strtolower(trim($h));
            if ($h === '@' || $h === '') {
                return $domaine.'.';
            }

            return str_ends_with($h, '.') ? $h : (str_contains($h, '.') ? $h.'.' : $h.'.'.$domaine.'.');
        };

        return match ($type) {
            'CNAME', 'NS', 'ALIAS', 'PTR' => $hote($v),
            'MX' => preg_match('/^(\d+)\s+(\S+)$/', $v, $m) ? $m[1].' '.$hote($m[2]) : $v,
            'SRV' => preg_match('/^(\d+)\s+(\d+)\s+(\d+)\s+(\S+)$/', $v, $m) ? "$m[1] $m[2] $m[3] ".$hote($m[4]) : $v,
            'TXT', 'SPF' => self::txt($v),
            'AAAA' => filter_var($v, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? inet_ntop(inet_pton($v)) : $v,
            default => $v,
        };
    }

    /** Un TXT entre guillemets, coupé en morceaux de 255 caractères au plus (« "a" "b" »), comme le veut le DNS. */
    public static function txt(string $v): string
    {
        // Le texte entier : les morceaux entre guillemets mis bout à bout, sinon la valeur telle quelle
        $texte = preg_match_all('/"((?:[^"\\\\]|\\\\.)*)"/', $v, $m) ? implode('', $m[1]) : str_replace('"', '\\"', $v);
        $morceaux = [];
        while ($texte !== '') {
            $n = 255;
            // Ne jamais couper au milieu d'un caractère échappé (\" ou \\)
            while ($n > 1 && (strlen($p = substr($texte, 0, $n)) - strlen(rtrim($p, '\\'))) % 2 === 1) {
                $n--;
            }
            $morceaux[] = '"'.substr($texte, 0, $n).'"';
            $texte = (string) substr($texte, $n);
        }

        return $morceaux ? implode(' ', $morceaux) : '""';
    }

    /**
     * Copie la zone du domaine depuis Hostinger. Rien n'est envoyé si elle n'a pas changé depuis la dernière copie
     * (sauf $forcer). Renvoie null si tout va bien, sinon le message d'erreur.
     */
    public static function copier(string $domaine, bool $forcer = false, ?array $lignes = null): ?string
    {
        $c = self::client();
        if (! $c) {
            return 'Nos serveurs de noms ne sont pas installés ici.';
        }
        $lignes ??= Dns::zone($domaine);
        if ($lignes === null) {
            return Dns::$erreur ?: 'Zone illisible chez Hostinger.';
        }
        $voulu = self::voulu($domaine, $lignes);
        $empreinte = sha1(json_encode($voulu));
        $zone = $domaine.'.';
        try {
            $actuelle = $c->get('/zones/'.$zone);
            if (! $actuelle->successful() && ! in_array($actuelle->status(), [404, 422], true)) {
                return 'PowerDNS refuse : '.self::message($actuelle);
            }
            if (! $actuelle->successful()) {
                $r = $c->post('/zones', ['name' => $zone, 'kind' => 'Master', 'nameservers' => [], 'soa_edit_api' => 'DEFAULT',
                    'rrsets' => array_values(array_map(fn ($g) => self::rrset($g, 'REPLACE'), $voulu))]);
            } else {
                // « Master » : la zone part vers les serveurs liés (Configuration multi-serveur) quand elle change
                if ($actuelle->json('kind') !== 'Master') {
                    $c->put('/zones/'.$zone, ['kind' => 'Master']);
                }
                if (! $forcer && Reglage::where('cle', self::COPIE.'.'.$domaine)->value('valeur') === $empreinte) {
                    return null;
                }
                $changements = array_values(array_map(fn ($g) => self::rrset($g, 'REPLACE'), $voulu));
                foreach ((array) $actuelle->json('rrsets') as $g) {
                    $cle = strtolower((string) $g['name']).'|'.$g['type'];
                    if ($g['type'] !== 'SOA' && ! isset($voulu[$cle])) {
                        $changements[] = ['name' => $g['name'], 'type' => $g['type'], 'changetype' => 'DELETE'];
                    }
                }
                $r = $c->patch('/zones/'.$zone, ['rrsets' => $changements]);
            }
        } catch (\Throwable $e) {
            return 'PowerDNS ne répond pas.';
        }
        if (! $r->successful()) {
            Log::warning('Copie DNS refusée', ['domaine' => $domaine, 'reponse' => mb_strimwidth($r->body(), 0, 500)]);

            return 'PowerDNS refuse : '.self::message($r);
        }
        Reglage::updateOrCreate(['cle' => self::COPIE.'.'.$domaine], ['valeur' => $empreinte]);

        return null;
    }

    /** Après une modification dans Administration DNS : la copie suit tout de suite (une erreur est seulement notée). */
    public static function suivre(string $domaine): void
    {
        if (self::client() && ($e = self::copier($domaine))) {
            Log::warning('Copie DNS après modification', ['domaine' => $domaine, 'erreur' => $e]);
        }
    }

    /** Copie toutes les zones du compte Hostinger ; les zones de domaines qui n'y sont plus sont retirées. */
    public static function copierTout(bool $forcer = false): array
    {
        $domaines = Dns::domaines();
        $c = self::client();
        if ($domaines === null || ! $c) {
            return ['le' => now()->timestamp, 'zones' => 0, 'erreurs' => ['*' => $c ? 'Liste des domaines illisible chez Hostinger.' : 'Nos serveurs de noms ne sont pas installés ici.']];
        }
        $erreurs = [];
        $noms = array_column($domaines, 'domaine');
        // Toutes les zones lues EN MÊME TEMPS chez Hostinger (une à une, c'était 10 s)
        $zones = Hostinger::ensemble(array_combine($noms, array_map(fn ($d) => '/api/dns/v1/zones/'.$d, $noms)) ?: []);
        foreach ($noms as $d) {
            if ($e = self::copier($d, $forcer, is_array($zones[$d] ?? null) ? Dns::lignes($zones[$d]) : null)) {
                $erreurs[$d] = $e;
            }
        }
        if ($noms && ($etat = self::etat())) {
            foreach (array_diff($etat['zones'], $noms) as $vieille) {
                $c->delete('/zones/'.$vieille.'.');
                Reglage::where('cle', self::COPIE.'.'.$vieille)->delete();
            }
        }
        $bilan = ['le' => now()->timestamp, 'zones' => count($noms) - count($erreurs), 'total' => count($noms), 'erreurs' => $erreurs];
        Reglage::updateOrCreate(['cle' => self::COPIE], ['valeur' => json_encode($bilan, JSON_UNESCAPED_UNICODE)]);

        return $bilan;
    }

    private static function rrset(array $g, string $changement): array
    {
        return ['name' => $g['name'], 'type' => $g['type'], 'ttl' => $g['ttl'], 'changetype' => $changement,
            'records' => array_map(fn ($v) => ['content' => $v, 'disabled' => false], $g['records'])];
    }

    private static function message($r): string
    {
        return mb_strimwidth((string) ($r->json('error') ?? 'code '.$r->status()), 0, 200, '…');
    }
}
