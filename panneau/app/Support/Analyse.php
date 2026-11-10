<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * L'analyse de l'utilisation et des coûts : ce serveur aujourd'hui, l'ancien, l'estimation après la bascule, la bonne
 * taille de serveur, ce qu'on peut économiser. Calculée sur les moyennes de 7 jours (mesures Hostinger) et l'inventaire.
 */
class Analyse
{
    /** @return array<int, array{0:string,1:string}> lignes [icône, texte] */
    public static function lignes(?array $inventaire): array
    {
        $n = Mesures::resume(Mesures::serie('nouveau', '7j'));
        $a = Mesures::resume(Mesures::serie('ancien', '7j'));
        $fn = Mesures::fiche('nouveau');
        $fa = Mesures::fiche('ancien');
        $ram = $fn['memory'] * 1048576;
        $disque = $fn['disk'] * 1048576;
        $o = fn ($v) => Graphe::octets((float) $v);
        $l = [];

        if (! $n['points']) {
            return [['information-circle', 'Les mesures arrivent : ajoutez le jeton Hostinger dans la feuille Connecteurs du volet Claude, puis attendez 30 minutes.']];
        }
        $l[] = ['server', sprintf('Ce serveur (%s) : processeur %s, mémoire %s sur %s, disque %s sur %s (moyennes 7 jours).',
            $fn['plan'], Graphe::pct($n['cpu']), $o($n['ram']), $o($ram), $o($n['disque']), $o($disque))];

        if ($a['points']) {
            $l[] = ['server-stack', sprintf('Ancien serveur (%s) : processeur %s, mémoire %s, disque %s.', $fa['plan'], Graphe::pct($a['cpu']), $o($a['ram']), $o($a['disque']))];
            // Après la bascule : tout l'ancien arrive ici (estimation haute : les deux systèmes s'additionnent)
            $cpu = $n['cpu'] + $a['cpu'] * ($fa['cpus'] / max(1, $fn['cpus']));
            $memoire = $n['ram'] + $a['ram'];
            $place = $n['disque'] + $a['disque'];
            $l[] = ['arrow-trending-up', sprintf('Après la bascule (estimation haute) : processeur ≈ %s, mémoire ≈ %s (%s), disque ≈ %s (%s).',
                Graphe::pct($cpu), $o($memoire), Graphe::pct($memoire / $ram * 100), $o($place), Graphe::pct($place / $disque * 100))];
            if ($memoire / $ram < 0.4 && $cpu < 30 && $place / $disque < 0.4) {
                $l[] = ['light-bulb', 'Un forfait plus petit (KVM 2 : 2 cœurs, 8 Go, 100 Go) suffirait : à choisir au prochain renouvellement.'];
            } elseif ($memoire / $ram < 0.85 && $cpu < 75) {
                $l[] = ['check-circle', 'La taille KVM 4 est la bonne : le KVM 2 (8 Go de mémoire) serait trop juste une fois les sites arrivés.'];
            } else {
                $l[] = ['exclamation-triangle', 'Ce serveur sera juste après la bascule : prévoir le KVM 8 ou alléger avant.'];
            }
            if (($fa['state'] ?? 'running') === 'running') {
                $l[] = ['banknotes', 'La vraie économie : une fois la bascule vérifiée, résilier l\'ancien serveur. Un KVM 4 en moins à payer chaque mois.'];
            }
        }

        // Mémoire gardée par l'antivirus en permanence
        $clam = collect($inventaire['services'] ?? [])->firstWhere('id', 'clamav-daemon');
        if ($clam && $clam['memoire'] > 700 * 1048576) {
            $l[] = ['cpu-chip', sprintf('L\'antivirus ClamAV garde %s de mémoire en permanence : une analyse programmée (sans démon) libérerait cette mémoire.', $o($clam['memoire']))];
        }

        // Trafic des 30 jours face au forfait (16 To par mois et par serveur)
        $t = 0;
        foreach (array_keys(config('serveurs')) as $s) {
            $r = Mesures::resume(Mesures::serie($s, '30j'));
            $t = max($t, $r['entrant'] + $r['sortant']);
        }
        $forfait = $fn['bandwidth'] * 1000000; // Hostinger compte en Mo décimaux : 16 384 000 Mo = 16 To
        $l[] = ['arrows-up-down', sprintf('Trafic : %s sur 30 jours au plus pour un serveur, soit %s des %s To inclus chaque mois. Aucun surcoût.',
            $o($t), Graphe::pct($t / max(1, $forfait) * 100, 1), number_format($forfait / 1e12, 0, ',', ' '))];

        // Claude (API) : ce qu'il a coûté sur 30 jours
        $claude = Cache::remember('tableau-claude-30j', 600, function () {
            try {
                $r = Http::baseUrl((string) config('services.claude.url'))
                    ->withHeaders(['x-wintg-secret' => (string) config('services.claude.secret')])->timeout(4)->get('/utilisation');

                return $r->ok() ? (float) ($r->json('periodes.mois.cout') ?? 0) : null;
            } catch (\Throwable) {
                return null;
            }
        });
        if ($claude !== null) {
            $l[] = ['sparkles', sprintf('Claude (API) : %s $ sur 30 jours. Les tâches de nuit utilisent Sonnet et Haiku, moins chers, et ont un plafond par passage.', number_format($claude, 2, ',', ' '))];
        }

        return $l;
    }
}
