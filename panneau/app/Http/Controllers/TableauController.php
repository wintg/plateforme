<?php

namespace App\Http\Controllers;

use App\Models\Reglage;
use App\Support\Analyse;
use App\Support\Graphe;
use App\Support\Inventaire;
use App\Support\Machine;
use App\Support\Mesures;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * La vue d'ensemble de CE serveur (wintg-fr1) : valeurs en direct (/proc) et mesures Hostinger (toutes les 30 min),
 * bande passante entrante et sortante, activité, inventaire des outils, analyse des coûts.
 * La page se met à jour seule : /tableau/contenu renvoie le contenu, remplacé toutes les 10 s sans recharger la page.
 */
class TableauController extends Controller
{
    public function afficher(Request $request)
    {
        return view('tableau', $this->donnees($this->periode($request)));
    }

    /** Le contenu seul (sans en-tête ni volet), pour la mise à jour en direct. */
    public function contenu(Request $request)
    {
        return response()->view('partials.tableau-contenu', $this->donnees($this->periode($request)))
            ->header('Cache-Control', 'no-store');
    }

    private function periode(Request $request): string
    {
        return array_key_exists((string) $request->query('periode'), Mesures::PERIODES) ? (string) $request->query('periode') : '24h';
    }

    private function donnees(string $periode): array
    {
        $serveur = 'nouveau';
        $p = Mesures::PERIODES[$periode];
        $serie = Mesures::serie($serveur, $periode);
        $resume = Mesures::resume($serie);
        $avant = Mesures::resume(Mesures::serie($serveur, $periode, 1));
        $fiche = Mesures::fiche($serveur);
        $ram = $fiche['memory'] * 1048576;
        $place = $fiche['disk'] * 1048576;
        $inventaire = Inventaire::lire();

        // En direct (lu dans /proc à chaque mise à jour)
        $direct = Machine::direct();
        $memoire = Machine::memoire();
        $disque = Machine::disque();
        $actuel = [
            'cpu' => $direct['cpu'] ?? (Machine::charge()['pct'] ?? null),
            'ram' => $memoire ? ($memoire['total'] - $memoire['dispo']) * 1073741824 : null,
            'disque' => $disque ? ($disque['total'] - $disque['libre']) * 1073741824 : null,
        ];

        // Un écart avec la période d'avant n'a de sens que si elle a presque autant de mesures
        $comparable = $avant['points'] >= 0.8 * max(1, $resume['points']);
        $ecart = fn ($maintenant, $alors) => $comparable ? Graphe::ecart($maintenant, $alors) : null;
        $etiquette = fn ($t) => $periode === '24h' ? $t['debut']->format('H').' h'
            : ($periode === '7j' ? $t['debut']->locale('fr')->isoFormat('ddd H').' h' : $t['debut']->locale('fr')->isoFormat('D MMM'));
        $titres = fn (string $champ, callable $format) => array_map(fn ($t) => $etiquette($t).' : '.($t['n'] ? $format($t[$champ]) : 'pas de mesure'), $serie);
        $pct = fn ($v) => Graphe::pct($v, 1);
        $o = fn ($v) => Graphe::octets((float) $v);
        $debit = fn ($v) => $v === null ? '-' : Graphe::octets($v).'/s';

        $tuiles = [
            ['nom' => 'Processeur', 'icone' => 'bolt', 'valeur' => Graphe::pct($actuel['cpu']), 'direct' => true,
             'sous' => 'Moyenne '.$p['nom'].' : '.Graphe::pct($resume['cpu'], 1).($resume['pic_cpu'] !== null ? ' · pic '.Graphe::pct($resume['pic_cpu']) : ''),
             'ecart' => $ecart($resume['cpu'], $avant['cpu']),
             'graphe' => Graphe::aire(array_column($serie, 'cpu'), max(10, (float) ($resume['pic_cpu'] ?? 0) * 1.15), $titres('cpu', $pct))],
            ['nom' => 'Mémoire', 'icone' => 'cpu-chip', 'valeur' => $actuel['ram'] !== null ? Graphe::octets($actuel['ram']) : '-', 'direct' => true,
             'sous' => 'sur '.Graphe::octets($ram).' · '.Graphe::pct($actuel['ram'] !== null ? $actuel['ram'] / $ram * 100 : null),
             'ecart' => $ecart($resume['ram'], $avant['ram']),
             'graphe' => Graphe::aire(array_column($serie, 'ram'), $ram, $titres('ram', $o))],
            ['nom' => 'Disque', 'icone' => 'circle-stack', 'valeur' => $actuel['disque'] !== null ? Graphe::octets($actuel['disque']) : '-', 'direct' => true,
             'sous' => 'sur '.Graphe::octets($place).' · '.Graphe::pct($actuel['disque'] !== null ? $actuel['disque'] / $place * 100 : null),
             'ecart' => $ecart($resume['disque'], $avant['disque']),
             'graphe' => Graphe::aire(array_column($serie, 'disque'), $place * 0.5, $titres('disque', $o))],
            ['nom' => 'Trafic entrant', 'icone' => 'arrow-down-tray', 'valeur' => Graphe::octets($resume['entrant']), 'direct' => false,
             'sous' => 'reçu en '.$p['nom'].' · en ce moment '.$debit($direct['entrant']), 'ecart' => $ecart($resume['entrant'], $avant['entrant']),
             'graphe' => Graphe::miniBarres(array_column($serie, 'entrant'), $titres('entrant', $o))],
            ['nom' => 'Trafic sortant', 'icone' => 'arrow-up-tray', 'valeur' => Graphe::octets($resume['sortant']), 'direct' => false,
             'sous' => 'envoyé en '.$p['nom'].' · en ce moment '.$debit($direct['sortant']), 'ecart' => $ecart($resume['sortant'], $avant['sortant']),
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

        // Charge moyenne : cette période (plein) et celle d'avant (hachures, seulement si elle est complète)
        $avantSur = fn ($v) => $comparable ? $v : null;
        $charges = [
            ['Processeur', $resume['cpu'], $avantSur($avant['cpu'])],
            ['Mémoire', $resume['ram'] !== null ? $resume['ram'] / $ram * 100 : null, $avantSur($avant['ram'] !== null ? $avant['ram'] / $ram * 100 : null)],
            ['Disque', $resume['disque'] !== null ? $resume['disque'] / $place * 100 : null, $avantSur($avant['disque'] !== null ? $avant['disque'] / $place * 100 : null)],
        ];
        $comparaison = Graphe::barres(
            [[array_map(fn ($c) => (float) $c[1], $charges), 'plein'], [array_map(fn ($c) => (float) $c[2], $charges), 'hachure']],
            array_map(fn ($c) => $c[0].' : '.Graphe::pct($c[1], 1).($c[2] !== null ? ' (avant : '.Graphe::pct($c[2], 1).')' : ''), $charges),
            max(10, ...array_map(fn ($c) => (float) max($c[1], $c[2]), $charges)) * 1.15, 300, 160, false,
        );

        // Mémoire par service (inventaire) : les 5 plus gros, puis le reste
        $anneau = null;
        if ($inventaire && $memoire) {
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

        return [
            'serveur' => config('serveurs.nouveau'), 'periode' => $periode, 'periodes' => Mesures::PERIODES,
            'fiche' => $fiche, 'tuiles' => $tuiles, 'resume' => $resume, 'bande' => $bande, 'axeX' => $axeX,
            'maxTrafic' => $maxTrafic, 'comparaison' => $comparaison, 'charges' => $charges, 'anneau' => $anneau,
            'activite' => Mesures::activite($serveur), 'inventaire' => $inventaire, 'direct' => $direct,
            'analyse' => Analyse::lignes($inventaire), 'allume' => Machine::allume(),
            'mesures' => $resume['points'] > 0, 'avis' => $this->avis($inventaire), 'heure' => now()->format('H:i:s'),
        ];
    }

    /** Le bandeau du haut : ce qui demande une action. [icône, texte, tâche de Claude à lancer ou null] */
    private function avis(?array $inventaire): ?array
    {
        if (! Reglage::existe('jeton_hostinger')) {
            return ['key', 'Ajoutez le jeton Hostinger dans la feuille Connecteurs du volet Claude pour voir les graphiques.', null];
        }
        if ($inventaire && $inventaire['redemarrage']) {
            return ['arrow-path', 'Un redémarrage du serveur est nécessaire pour finir des mises à jour : demandez-le à Claude dans le volet.', null];
        }
        if ($inventaire && $inventaire['mises_a_jour']['securite'] > 0) {
            $enCours = $this->tacheEnCours() === 'mises-a-jour';

            return ['shield-exclamation', $enCours
                ? 'Claude installe les mises à jour de sécurité en ce moment : suivez-le dans le volet.'
                : $inventaire['mises_a_jour']['securite'].' mise(s) à jour de sécurité en attente.', $enCours ? null : 'mises-a-jour'];
        }

        return null;
    }

    private function tacheEnCours(): ?string
    {
        try {
            $r = Http::baseUrl((string) config('services.claude.url'))
                ->withHeaders(['x-wintg-secret' => (string) config('services.claude.secret')])->connectTimeout(1)->timeout(2)->get('/sante');

            return $r->ok() ? $r->json('tache') : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
