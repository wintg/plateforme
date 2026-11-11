<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Serveurs de noms : pour chaque domaine du compte Hostinger, les serveurs qui gardent sa zone DNS (déclarés chez
 * Hostinger, le bureau d'enregistrement). Tant que ce sont ceux de Hostinger (*.dns-parking.com), la page
 * Administration DNS commande le domaine ; sinon la zone est gérée ailleurs (Cloudflare…).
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

    /** Une ligne par domaine : serveurs de noms, qui s'en occupe, serveurs « enfants », verrou. */
    public static function liste(): array
    {
        $fiches = self::fiches();

        return collect(Dns::domaines() ?? [])->map(function ($d) use ($fiches) {
            $f = $fiches[$d['domaine']] ?? null;
            $ns = $f ? array_values(array_filter(array_map(fn ($x) => strtolower(trim((string) $x)), (array) ($f['name_servers'] ?? [])))) : [];
            if ($ns && self::fournisseur($ns) === 'Hostinger' && self::paireHostinger($d['domaine']) !== $ns) {
                \App\Models\Reglage::updateOrCreate(['cle' => self::MEMOIRE.$d['domaine']], ['valeur' => json_encode($ns)]);
            }

            return [
                'domaine' => $d['domaine'],
                'lu' => $f !== null,
                'serveurs' => $ns,
                'fournisseur' => self::fournisseur($ns),
                'enfants' => (array) ($f['child_name_servers'] ?? []),
                'verrouille' => (bool) ($f['is_locked'] ?? false),
            ];
        })->all();
    }

    /** La paire de serveurs Hostinger de ce domaine, vue la dernière fois qu'il était chez Hostinger ([] si jamais vue). */
    public static function paireHostinger(string $domaine): array
    {
        $v = \App\Models\Reglage::where('cle', self::MEMOIRE.$domaine)->value('valeur');

        return $v ? (array) json_decode($v, true) : [];
    }

    /**
     * Le serveur connaît-il la zone du domaine ? On lui demande directement le SOA du domaine (UDP, sans récursion) :
     * oui = réponse « faisant autorité » avec une réponse ; non = il ne la connaît pas ; null = injoignable.
     */
    public static function connaitZone(string $serveur, string $domaine): ?bool
    {
        if (self::$sonde) {
            return (self::$sonde)($serveur, $domaine);
        }
        $ip = Adresses::resout($serveur, 4)[0] ?? null;
        if (! $ip) {
            return null;
        }
        $id = random_int(1, 65535);
        $q = pack('nnnnnn', $id, 0, 1, 0, 0, 0);
        foreach (explode('.', rtrim($domaine, '.')) as $l) {
            $q .= chr(strlen($l)).$l;
        }
        $q .= "\0".pack('nn', 6, 1);
        for ($essai = 0; $essai < 2; $essai++) {
            $s = @stream_socket_client('udp://'.$ip.':53', $no, $msg, 3);
            if (! $s) {
                continue;
            }
            stream_set_timeout($s, 3);
            fwrite($s, $q);
            $r = (string) fread($s, 1024);
            fclose($s);
            if (strlen($r) >= 12) {
                $h = unpack('nid/nflags/nqd/nan', substr($r, 0, 8));
                if ($h['id'] === $id) {
                    return ($h['flags'] & 0x0400) !== 0 && ($h['flags'] & 0x000F) === 0 && $h['an'] > 0;
                }
            }
        }

        return null;
    }

    public static function fournisseur(array $ns): string
    {
        if ($ns === []) {
            return '?';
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
        Cache::forget('ns-fiches');
        Cache::forget('dns-ns-'.$domaine);
        if (! $r) {
            return 'Jeton Hostinger absent (volet Claude > Connecteurs).';
        }

        return $r->successful() ? null : Dns::message($r->json(), $r->status());
    }
}
