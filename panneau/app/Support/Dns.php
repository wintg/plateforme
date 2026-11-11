<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Administration DNS : les zones de nos domaines sont chez Hostinger (serveurs dns-parking.com). Le panneau les lit et les
 * modifie par l'API Hostinger (jeton du volet Claude). Chez Hostinger, un « groupe » = un nom + un type (ex. @ A) avec un TTL
 * et une ou plusieurs valeurs : on remplace toujours le groupe entier (overwrite = true), ou on le supprime s'il devient vide.
 * Chaque changement est d'abord vérifié par Hostinger (/validate) ; Hostinger garde une sauvegarde de la zone à chaque fois.
 */
class Dns
{
    public const TYPES = ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'CAA', 'SRV', 'ALIAS', 'NS'];

    public const TTL = [300 => '5 min', 3600 => '1 h', 14400 => '4 h', 86400 => '1 jour'];

    /** Exemples affichés dans le champ « Valeur », selon le type. */
    public const EXEMPLES = [
        'A' => '2.24.63.55', 'AAAA' => '2a02:4780:83:3c2b::1', 'CNAME' => 'domaine.com', 'MX' => '10 mail.domaine.com',
        'TXT' => 'v=spf1 -all', 'CAA' => '0 issue "letsencrypt.org"', 'SRV' => '10 5 443 serveur.domaine.com',
        'ALIAS' => 'domaine.com', 'NS' => 'ns1.domaine.com',
    ];

    private const RAISONS = [
        'Zone records update request' => 'Modification', 'Zone records delete request' => 'Suppression',
        'Zone records reset request' => 'Remise à zéro', 'Snapshot restore request' => 'Remise d’une sauvegarde',
    ];

    public static ?string $erreur = null;

    // ------------------------------------------------------------------ lecture

    /** Les domaines du compte Hostinger (un par nom, les plus récents d'abord retirés des doublons), gardés 10 min. */
    public static function domaines(): ?array
    {
        if (is_array($c = Cache::get('dns-domaines'))) {
            return $c;
        }
        $r = Hostinger::client()?->get('/api/domains/v1/portfolio');
        if (! $r || ! $r->successful()) {
            return null;
        }
        $liste = [];
        foreach ((array) $r->json() as $d) {
            $nom = strtolower((string) ($d['domain'] ?? ''));
            if ($nom === '' || (isset($liste[$nom]) && ($d['type'] ?? '') !== 'domain')) {
                continue;
            }
            $liste[$nom] = ['domaine' => $nom, 'statut' => (string) ($d['status'] ?? ''), 'expire' => $d['expires_at'] ?? null, 'gratuit' => ($d['type'] ?? '') === 'free_domain'];
        }
        ksort($liste);
        $liste = array_values($liste);
        Cache::put('dns-domaines', $liste, 600);

        return $liste;
    }

    /** « xn--ltou-5oa.dev » s'affiche « lètou.dev ». */
    public static function lisible(string $domaine): string
    {
        return function_exists('idn_to_utf8') ? (idn_to_utf8($domaine, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $domaine) : $domaine;
    }

    public static function connu(string $domaine): bool
    {
        return collect(self::domaines() ?? [])->contains('domaine', $domaine);
    }

    /** Les serveurs DNS publiés pour le domaine (gardés 1 h) : la zone de Hostinger ne compte que s'ils sont chez Hostinger. */
    public static function serveurs(string $domaine): array
    {
        return Cache::remember('dns-ns-'.$domaine, 3600, function () use ($domaine) {
            $ns = @dns_get_record($domaine, DNS_NS) ?: [];

            return collect($ns)->pluck('target')->filter()->map(fn ($t) => strtolower(rtrim($t, '.')))->sort()->values()->all();
        });
    }

    /**
     * La zone modifiée ici sert-elle vraiment ? Oui si les serveurs du domaine sont ceux de Hostinger, ou les nôtres
     * (ils gardent une copie de la zone de Hostinger, mise à jour après chaque modification).
     */
    public static function zoneActive(array $serveurs): bool
    {
        return $serveurs !== [] && collect($serveurs)->every(fn ($s) => str_ends_with($s, '.dns-parking.com') || ServeursNoms::estNotre($s));
    }

    /** Les enregistrements, une ligne par valeur : [nom, type, valeur (telle que Hostinger la garde), ttl, désactivé]. */
    public static function zone(string $domaine): ?array
    {
        $r = Hostinger::client()?->get('/api/dns/v1/zones/'.$domaine);
        if (! $r || ! $r->successful()) {
            self::$erreur = $r ? self::message($r->json(), $r->status()) : 'Jeton Hostinger absent (volet Claude > Connecteurs).';

            return null;
        }
        $lignes = [];
        foreach ((array) $r->json() as $g) {
            foreach ((array) ($g['records'] ?? []) as $e) {
                $lignes[] = ['nom' => (string) ($g['name'] ?? '@'), 'type' => (string) ($g['type'] ?? ''), 'valeur' => (string) ($e['content'] ?? ''),
                    'ttl' => (int) ($g['ttl'] ?? 14400), 'desactive' => (bool) ($e['is_disabled'] ?? false)];
            }
        }
        $ordre = array_flip(self::TYPES);
        usort($lignes, fn ($a, $b) => [$ordre[$a['type']] ?? 99, $a['nom'] === '@' ? '' : $a['nom'], $a['valeur']]
            <=> [$ordre[$b['type']] ?? 99, $b['nom'] === '@' ? '' : $b['nom'], $b['valeur']]);

        return $lignes;
    }

    /** Les sauvegardes automatiques de la zone chez Hostinger (10 dernières). */
    public static function sauvegardes(string $domaine): array
    {
        $r = Hostinger::client()?->get('/api/dns/v1/snapshots/'.$domaine);
        if (! $r || ! $r->successful()) {
            return [];
        }

        return collect((array) $r->json())->take(10)->map(fn ($s) => [
            'id' => (int) ($s['id'] ?? 0), 'date' => $s['created_at'] ?? null,
            'raison' => self::RAISONS[$s['reason'] ?? ''] ?? (string) ($s['reason'] ?? ''),
        ])->filter(fn ($s) => $s['id'] > 0)->values()->all();
    }

    // ------------------------------------------------------------------ valeurs

    /** Ce qu'on montre et qu'on modifie : un TXT sans ses guillemets, un nom d'hôte sans le point final. */
    public static function afficher(string $type, string $valeur): string
    {
        if ($type === 'TXT' && preg_match('/^"(.*)"$/s', $valeur, $m)) {
            return str_replace('\\"', '"', $m[1]);
        }

        return $valeur;
    }

    /**
     * Vérifie et met une valeur dans la forme de Hostinger. Renvoie [valeur, null] ou [null, message d'erreur].
     */
    public static function preparer(string $type, string $valeur, string $nom): array
    {
        $v = trim(preg_replace('/\s+/', ' ', $valeur));
        $hote = '/^(?=.{1,253}\.?$)([a-z0-9_]([a-z0-9_-]{0,61}[a-z0-9])?\.)*[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.?$/i';
        $fqdn = fn ($h) => rtrim(strtolower($h), '.').'.';

        return match ($type) {
            'A' => filter_var($v, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? [$v, null] : [null, 'Une adresse IPv4, comme 2.24.63.55.'],
            'AAAA' => filter_var($v, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? [strtolower($v), null] : [null, 'Une adresse IPv6, comme 2a02:4780:83:3c2b::1.'],
            'CNAME', 'ALIAS' => preg_match($hote, $v) && str_contains(rtrim($v, '.'), '.') ? [$fqdn($v), null] : [null, 'Un nom de domaine complet, comme domaine.com.'],
            'NS' => $nom === '@' ? [null, 'Les serveurs DNS du domaine se changent chez Hostinger, pas ici.']
                : (preg_match($hote, $v) && str_contains(rtrim($v, '.'), '.') ? [$fqdn($v), null] : [null, 'Un serveur DNS, comme ns1.domaine.com.']),
            'MX' => preg_match('/^(\d{1,5}) (\S+)$/', $v, $m) && (int) $m[1] <= 65535 && preg_match($hote, $m[2])
                ? [((int) $m[1]).' '.$fqdn($m[2]), null] : [null, 'La priorité puis le serveur, comme 10 mail.domaine.com.'],
            'SRV' => preg_match('/^(\d{1,5}) (\d{1,5}) (\d{1,5}) (\S+)$/', $v, $m) && preg_match($hote, $m[4])
                ? [((int) $m[1]).' '.((int) $m[2]).' '.((int) $m[3]).' '.$fqdn($m[4]), null] : [null, 'Priorité, poids, port puis serveur, comme 10 5 443 serveur.domaine.com.'],
            'CAA' => preg_match('/^(0|128) (issue|issuewild|iodef) "?([^"\s]+)"?$/i', $v, $m)
                ? [$m[1].' '.strtolower($m[2]).' "'.$m[3].'"', null] : [null, 'Comme 0 issue "letsencrypt.org".'],
            'TXT' => $v === '' || mb_strlen($v) > 2048 ? [null, 'Un texte de 1 à 2 048 caractères.']
                : ['"'.str_replace('"', '\\"', preg_match('/^"(.*)"$/s', $v, $m) ? $m[1] : $v).'"', null],
            default => [null, 'Type inconnu.'],
        };
    }

    /** « www.domaine.com » ou « domaine.com » tapés en entier deviennent « www » et « @ ». Renvoie null si le nom est mauvais. */
    public static function nom(string $nom, string $domaine): ?string
    {
        $n = strtolower(trim($nom));
        $n = rtrim($n, '.');
        if ($n === '' || $n === '@' || $n === $domaine) {
            return '@';
        }
        if (str_ends_with($n, '.'.$domaine)) {
            $n = substr($n, 0, -strlen('.'.$domaine));
        }

        return preg_match('/^(\*\.)?[a-z0-9_]([a-z0-9_-]{0,61}[a-z0-9_])?(\.[a-z0-9_]([a-z0-9_-]{0,61}[a-z0-9_])?)*$|^\*$/', $n) ? $n : null;
    }

    // ------------------------------------------------------------------ mettre un domaine sur ce serveur

    /** TTL des enregistrements posés par « Mettre sur ce serveur » : 5 min, pour que tout le monde suive vite. */
    public const TTL_SERVEUR = 300;

    /** Les adresses IPv4 vues par tout le monde pour le domaine (gardées 5 min), pour la liste des domaines. */
    public static function adresses(string $domaine): array
    {
        return Cache::remember('dns-a-'.$domaine, 300, function () use ($domaine) {
            return collect(@dns_get_record($domaine, DNS_A) ?: [])->pluck('ip')->filter()->sort()->values()->all();
        });
    }

    /**
     * Ce que « Mettre sur ce serveur » change : le site seulement (@, www, et * s'il existe), jamais les e-mails (MX, mail…).
     * Renvoie [[nom, type, valeurs avant, valeurs après], …], seulement ce qui change ; « après » vide = groupe supprimé
     * (un ALIAS sur @ gênerait l'enregistrement A). Les suppressions passent en premier.
     */
    public static function plan(string $domaine, array $lignes, string $ip4, ?string $ip6): array
    {
        $g = fn ($n, $t) => collect($lignes)->where('nom', $n)->where('type', $t)->pluck('valeur')->values()->all();
        $plan = [];
        $poser = function (string $n, string $t, array $apres) use (&$plan, $g) {
            $avant = $g($n, $t);
            if ($avant != $apres) {
                $plan[] = [$n, $t, $avant, $apres];
            }
        };
        $poser('@', 'ALIAS', []);
        $poser('@', 'A', [$ip4]);
        if ($ip6) {
            $poser('@', 'AAAA', [$ip6]);
        }
        if ($g('www', 'CNAME') || (! $g('www', 'A') && ! $g('www', 'AAAA'))) {
            $poser('www', 'CNAME', [$domaine.'.']);
        } else {
            $poser('www', 'A', [$ip4]);
            if ($ip6) {
                $poser('www', 'AAAA', [$ip6]);
            }
        }
        if ($g('*', 'A')) {
            $poser('*', 'A', [$ip4]);
        }
        if ($ip6 && $g('*', 'AAAA')) {
            $poser('*', 'AAAA', [$ip6]);
        }
        usort($plan, fn ($a, $b) => ($a[3] === [] ? 0 : 1) <=> ($b[3] === [] ? 0 : 1));

        return $plan;
    }

    /** « A @ : 72.61.231.11 → 2.24.63.55 » */
    public static function decrirePlan(array $etape): string
    {
        [$n, $t, $avant, $apres] = $etape;

        return $t.' '.$n.' : '.($avant ? implode(', ', $avant) : 'rien').' → '.($apres ? implode(', ', $apres) : 'supprimé');
    }

    // ------------------------------------------------------------------ écriture

    /**
     * Remplace un groupe (nom + type) par ces valeurs, ou le supprime si la liste est vide.
     * Hostinger vérifie d'abord. Renvoie null si tout va bien, sinon le message d'erreur.
     */
    public static function ecrireGroupe(string $domaine, string $nom, string $type, int $ttl, array $valeurs): ?string
    {
        $c = Hostinger::client();
        if (! $c) {
            return 'Jeton Hostinger absent (volet Claude > Connecteurs).';
        }
        $url = '/api/dns/v1/zones/'.$domaine;
        if ($valeurs === []) {
            $r = $c->delete($url, ['filters' => [['name' => $nom, 'type' => $type]]]);

            return $r->successful() ? null : self::message($r->json(), $r->status());
        }
        $corps = ['overwrite' => true, 'zone' => [[
            'name' => $nom, 'type' => $type, 'ttl' => $ttl,
            'records' => array_map(fn ($v) => ['content' => $v], array_values(array_unique($valeurs))),
        ]]];
        $v = $c->post($url.'/validate', $corps);
        if (! $v->successful()) {
            return self::message($v->json(), $v->status());
        }
        $r = $c->put($url, $corps);

        return $r->successful() ? null : self::message($r->json(), $r->status());
    }

    /** Valider un groupe sans rien changer (avant de toucher à l'ancien, quand un enregistrement change de nom ou de type). */
    public static function validerGroupe(string $domaine, string $nom, string $type, int $ttl, array $valeurs): ?string
    {
        $r = Hostinger::client()?->post('/api/dns/v1/zones/'.$domaine.'/validate', ['overwrite' => true, 'zone' => [[
            'name' => $nom, 'type' => $type, 'ttl' => $ttl, 'records' => array_map(fn ($v) => ['content' => $v], array_values(array_unique($valeurs))),
        ]]]);

        return $r && $r->successful() ? null : ($r ? self::message($r->json(), $r->status()) : 'Jeton Hostinger absent.');
    }

    public static function restaurer(string $domaine, int $id): ?string
    {
        $r = Hostinger::client()?->post('/api/dns/v1/snapshots/'.$domaine.'/'.$id.'/restore');

        return $r && $r->successful() ? null : ($r ? self::message($r->json(), $r->status()) : 'Jeton Hostinger absent.');
    }

    /** Le premier message clair d'une réponse d'erreur de Hostinger. */
    public static function message(mixed $json, int $code): string
    {
        $j = is_array($json) ? $json : [];
        $detail = collect($j['errors'] ?? [])->flatten()->first();
        $texte = $detail ?: ($j['message'] ?? null);

        return 'Hostinger refuse'.($texte ? ' : '.mb_strimwidth((string) $texte, 0, 220, '…') : ' (code '.$code.')');
    }
}
