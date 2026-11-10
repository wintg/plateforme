<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * L'analyse de l'utilisation et des coûts de ce serveur : son usage, la bonne taille (jugée sur deux semaines avec les
 * sites en place), la mémoire gardée inutilement, le trafic face au forfait, ce que coûte Claude.
 */
class Analyse
{
    /** @return array<int, array{0:string,1:string}> lignes [icône, texte] */
    public static function lignes(?array $inventaire): array
    {
        $s7 = Mesures::resume(Mesures::serie('nouveau', '7j'));
        $f = Mesures::fiche('nouveau');
        $ram = $f['memory'] * 1048576;
        $disque = $f['disk'] * 1048576;
        $o = fn ($v) => Graphe::octets((float) $v);

        if (! $s7['points']) {
            return [['information-circle', 'Les mesures arrivent : ajoutez le jeton Hostinger dans la feuille Connecteurs du volet Claude, puis attendez 30 minutes.']];
        }
        $l = [['server', sprintf('Utilisation (moyennes 7 jours) : processeur %s, mémoire %s sur %s, disque %s sur %s.',
            Graphe::pct($s7['cpu']), $o($s7['ram']), $o($ram), $o($s7['disque']), $o($disque))]];

        // La bonne taille : seulement après deux semaines avec les sites en place
        $juger = config('serveurs.nouveau.juger_apres');
        if ($juger && now()->lt($juger)) {
            $l[] = ['clock', sprintf('Taille du serveur (%s) : à juger à partir du %s, sur deux semaines avec les sites en place. D\'ici là, des chiffres bas sont normaux.',
                $f['plan'], now()->parse($juger)->locale('fr')->isoFormat('D MMMM'))];
        } else {
            $s14 = Mesures::resume(Mesures::serie('nouveau', '30j'));
            $pic = (float) ($s14['pic_cpu'] ?? 0);
            $partRam = $s14['ram'] / $ram;
            if ($partRam < 0.4 && $pic < 35 && $s14['disque'] / $disque < 0.4) {
                $l[] = ['light-bulb', sprintf('Le serveur est grand pour ce qu\'il fait (mémoire %s, pic processeur %s) : le forfait plus petit (KVM 2 : 2 cœurs, 8 Go) suffirait au prochain renouvellement.', Graphe::pct($partRam * 100), Graphe::pct($pic))];
            } elseif ($partRam < 0.85 && $pic < 85) {
                $l[] = ['check-circle', sprintf('La taille %s est la bonne : mémoire %s, pic processeur %s. Un forfait plus petit serait trop juste.', $f['plan'], Graphe::pct($partRam * 100), Graphe::pct($pic))];
            } else {
                $l[] = ['exclamation-triangle', 'Le serveur est juste : prévoir un forfait plus grand ou alléger les services.'];
            }
        }

        // Mémoire gardée en permanence par l'antivirus
        $clam = collect($inventaire['services'] ?? [])->firstWhere('id', 'clamav-daemon');
        if ($clam && $clam['memoire'] > 700 * 1048576) {
            $l[] = ['cpu-chip', sprintf('L\'antivirus ClamAV garde %s de mémoire en permanence : une analyse programmée la nuit (sans démon) libérerait cette mémoire.', $o($clam['memoire']))];
        }

        // Trafic des 30 jours face au forfait (Hostinger compte en Mo décimaux : 16 384 000 Mo = 16 To)
        $t = Mesures::resume(Mesures::serie('nouveau', '30j'));
        $forfait = $f['bandwidth'] * 1000000;
        $l[] = ['arrows-up-down', sprintf('Trafic : %s reçus et %s envoyés sur 30 jours, soit %s des %s To inclus chaque mois. Aucun surcoût.',
            $o($t['entrant']), $o($t['sortant']), Graphe::pct(($t['entrant'] + $t['sortant']) / max(1, $forfait) * 100, 2), number_format($forfait / 1e12, 0, ',', ' '))];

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
            $l[] = ['sparkles', sprintf('Claude (API) : %s $ sur 30 jours. Les tâches de nuit utilisent Sonnet et Haiku, moins chers, avec un plafond par passage.', number_format($claude, 2, ',', ' '))];
        }

        return $l;
    }
}
