<?php

namespace App\Http\Controllers;

use App\Models\Reglage;
use App\Support\Analyse;
use App\Support\Graphe;
use App\Support\Inventaire;
use App\Support\Machine;
use App\Support\Mesures;
use Illuminate\Http\Request;

/**
 * La vue d'ensemble : les deux serveurs (mesures Hostinger toutes les 30 min + valeurs en direct pour celui-ci),
 * la bande passante entrante et sortante, l'activité, l'inventaire des outils et l'analyse des coûts.
 */
class TableauController extends Controller
{
    public function afficher(Request $request)
    {
        $serveurs = config('serveurs');
        $serveur = array_key_exists((string) $request->query('serveur'), $serveurs) ? (string) $request->query('serveur') : 'nouveau';
        $periode = array_key_exists((string) $request->query('periode'), Mesures::PERIODES) ? (string) $request->query('periode') : '24h';
        $p = Mesures::PERIODES[$periode];

        $serie = Mesures::serie($serveur, $periode);
        $resume = Mesures::resume($serie);
        $avant = Mesures::resume(Mesures::serie($serveur, $periode, 1));
        $fiche = Mesures::fiche($serveur);
        $ram = $fiche['memory'] * 1048576;
        $place = $fiche['disk'] * 1048576;
        $dernier = Mesures::dernier($serveur);
        $ici = $serveur === 'nouveau';
        $inventaire = Inventaire::lire();

        // Valeurs actuelles : en direct pour ce serveur, dernière mesure Hostinger pour l'autre
        $memoire = $ici ? Machine::memoire() : null;
        $disque = $ici ? Machine::disque() : null;
        $actuel = [
            'cpu' => $ici ? (Machine::charge()['pct'] ?? null) : ($dernier['cpu'] ?? null),
            'ram' => $ici && $memoire ? ($memoire['total'] - $memoire['dispo']) * 1073741824 : ($dernier['ram'] ?? null),
            'disque' => $ici && $disque ? ($disque['total'] - $disque['libre']) * 1073741824 : ($dernier['disque'] ?? null),
        ];

        // Un écart avec la période d'avant n'a de sens que si elle a presque autant de mesures
        $comparable = $avant['points'] >= 0.8 * max(1, $resume['points']);
        $ecart = fn ($maintenant, $alors) => $comparable ? Graphe::ecart($maintenant, $alors) : null;
        $etiquette = fn ($t) => $periode === '24h' ? $t['debut']->format('H').' h'
            : ($periode === '7j' ? $t['debut']->locale('fr')->isoFormat('ddd H').' h' : $t['debut']->locale('fr')->isoFormat('D MMM'));
        $titres = fn (string $champ, callable $format) => array_map(fn ($t) => $etiquette($t).' : '.($t['n'] ? $format($t[$champ]) : 'pas de mesure'), $serie);
        $pct = fn ($v) => Graphe::pct($v, 1);
        $o = fn ($v) => Graphe::octets((float) $v);

        $tuiles = [
            ['nom' => 'Processeur', 'icone' => 'bolt', 'valeur' => Graphe::pct($actuel['cpu']),
             'sous' => 'Moyenne '.$p['nom'].' : '.Graphe::pct($resume['cpu'], 1).($resume['pic_cpu'] !== null ? ' · pic '.Graphe::pct($resume['pic_cpu']) : ''),
             'ecart' => $ecart($resume['cpu'], $avant['cpu']),
             'graphe' => Graphe::aire(array_column($serie, 'cpu'), max(10, (float) ($resume['pic_cpu'] ?? 0) * 1.15), $titres('cpu', $pct))],
            ['nom' => 'Mémoire', 'icone' => 'cpu-chip', 'valeur' => $actuel['ram'] !== null ? Graphe::octets($actuel['ram']) : '-',
             'sous' => 'sur '.Graphe::octets($ram).' · '.Graphe::pct($actuel['ram'] !== null ? $actuel['ram'] / $ram * 100 : null),
             'ecart' => $ecart($resume['ram'], $avant['ram']),
             'graphe' => Graphe::aire(array_column($serie, 'ram'), $ram, $titres('ram', $o))],
            ['nom' => 'Disque', 'icone' => 'circle-stack', 'valeur' => $actuel['disque'] !== null ? Graphe::octets($actuel['disque']) : '-',
             'sous' => 'sur '.Graphe::octets($place).' · '.Graphe::pct($actuel['disque'] !== null ? $actuel['disque'] / $place * 100 : null),
             'ecart' => $ecart($resume['disque'], $avant['disque']),
             'graphe' => Graphe::aire(array_column($serie, 'disque'), $place * 0.5, $titres('disque', $o))],
            ['nom' => 'Trafic entrant', 'icone' => 'arrow-down-tray', 'valeur' => Graphe::octets($resume['entrant']),
             'sous' => 'reçu en '.$p['nom'], 'ecart' => $ecart($resume['entrant'], $avant['entrant']),
             'graphe' => Graphe::miniBarres(array_column($serie, 'entrant'), $titres('entrant', $o))],
            ['nom' => 'Trafic sortant', 'icone' => 'arrow-up-tray', 'valeur' => Graphe::octets($resume['sortant']),
             'sous' => 'envoyé en '.$p['nom'], 'ecart' => $ecart($resume['sortant'], $avant['sortant']),
             'graphe' => Graphe::miniBarres(array_column($serie, 'sortant'), $titres('sortant', $o))],
        ];

        // Bande passante : entrant (plein) et sortant (hachures), même échelle
        $maxTrafic = max(1, ...array_column($serie, 'entrant'), ...array_column($serie, 'sortant'));
        $bande = Graphe::barres(
            [[array_column($serie, 'entrant'), 'plein'], [array_column($serie, 'sortant'), 'hachure']],
            array_map(fn ($t) => $etiquette($t).' : entrant '.$o($t['entrant']).', sortant '.$o($t['sortant']), $serie),
            $maxTrafic,
        );
        $pas = max(1, intdiv(count($serie), 6));
        $axeX = [];
        foreach ($serie as $i => $t) {
            $axeX[] = $i % $pas === 0 ? $etiquette($t) : '';
        }

        // Charge moyenne : cette période (plein) et celle d'avant (hachures), en %
        $avantSur = fn ($v) => $comparable ? $v : null; // période d'avant incomplète : pas de comparaison
        $charges = [
            ['Processeur', $resume['cpu'], $avantSur($avant['cpu'])],
            ['Mémoire', $resume['ram'] !== null ? $resume['ram'] / $ram * 100 : null, $avantSur($avant['ram'] !== null ? $avant['ram'] / $ram * 100 : null)],
            ['Disque', $resume['disque'] !== null ? $resume['disque'] / $place * 100 : null, $avantSur($avant['disque'] !== null ? $avant['disque'] / $place * 100 : null)],
        ];
        $comparaison = Graphe::barres(
            [[array_map(fn ($c) => (float) $c[1], $charges), 'plein'], [array_map(fn ($c) => (float) $c[2], $charges), 'hachure']],
            array_map(fn ($c) => $c[0].' : '.Graphe::pct($c[1], 1).' (avant : '.Graphe::pct($c[2], 1).')', $charges),
            max(10, ...array_map(fn ($c) => (float) max($c[1], $c[2]), $charges)) * 1.15, 300, 160, false,
        );

        // Mémoire par service (inventaire) : les 5 plus gros, le reste, le libre
        $anneau = null;
        if ($ici && $inventaire && $memoire) {
            $total = $memoire['total'] * 1073741824;
            $utilise = ($memoire['total'] - $memoire['dispo']) * 1073741824;
            $gros = array_slice(array_values(array_filter($inventaire['services'], fn ($s) => $s['memoire'] > 0)), 0, 5);
            $teintes = ['#f3f3f3', '#c4c4c4', '#959595', '#6b6b6b', '#4a4a4a'];
            $segments = [];
            foreach ($gros as $i => $s) {
                $segments[] = [$s['memoire'], $teintes[$i], $s['nom'].' : '.$o($s['memoire']), $s['nom']];
            }
            $autres = max(0, $utilise - array_sum(array_column($gros, 'memoire')));
            $segments[] = [$autres, '#2f2f2f', 'Système et autres : '.$o($autres), 'Système et autres'];
            $anneau = ['svg' => Graphe::anneau(array_map(fn ($s) => [$s[0], $s[1], $s[2]], $segments), $total),
                'pct' => $utilise / $total * 100, 'segments' => $segments];
        }

        return view('tableau', [
            'serveurs' => $serveurs, 'serveur' => $serveur, 'periode' => $periode, 'periodes' => Mesures::PERIODES,
            'fiche' => $fiche, 'tuiles' => $tuiles, 'resume' => $resume, 'bande' => $bande, 'axeX' => $axeX,
            'maxTrafic' => $maxTrafic, 'comparaison' => $comparaison, 'charges' => $charges, 'anneau' => $anneau,
            'activite' => Mesures::activite($serveur), 'inventaire' => $ici ? $inventaire : null,
            'analyse' => Analyse::lignes($inventaire), 'allume' => $ici ? Machine::allume() : ($dernier['uptime'] ?? null),
            'jeton' => Reglage::existe('jeton_hostinger'), 'mesures' => $resume['points'] > 0 || $dernier !== null,
            'avis' => $this->avis($inventaire),
        ]);
    }

    /** Le bandeau du haut : ce qui demande une action (comme « solde bas » dans le modèle). */
    private function avis(?array $inventaire): ?array
    {
        if (! Reglage::existe('jeton_hostinger')) {
            return ['key', 'Ajoutez le jeton Hostinger dans la feuille Connecteurs du volet Claude pour voir les graphiques.'];
        }
        if ($inventaire && $inventaire['redemarrage']) {
            return ['arrow-path', 'Un redémarrage du serveur est nécessaire pour finir des mises à jour.'];
        }
        if ($inventaire && $inventaire['mises_a_jour']['securite'] > 0) {
            return ['shield-exclamation', $inventaire['mises_a_jour']['securite'].' mise(s) à jour de sécurité en attente : elles s\'installent seules la nuit, ou demandez-le à Claude.'];
        }

        return null;
    }
}
