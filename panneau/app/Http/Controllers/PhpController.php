<?php

namespace App\Http\Controllers;

use App\Services\Alerte;
use App\Support\Php;
use App\Support\Reglages;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Configuration PHP : versions, réglages communs, extensions et réserves PHP-FPM (voir App\Support\Php). */
class PhpController extends Controller
{
    public function index(Request $request)
    {
        $etat = Php::rafraichir(Php::etat(), $request->user());

        return view('php.index', ['etat' => $etat, 'net' => Php::dernieres(), 'enCours' => Php::enCours($etat)]);
    }

    /** Pour la page pendant une action longue : la tâche est-elle finie ? */
    public function tache()
    {
        $etat = Php::etat();

        return response()->json(['en_cours' => Php::enCours($etat), 'tache' => $etat['tache'] ?? null]);
    }

    /** Installer, mettre à jour ou retirer une version (long : la page suit la tâche). */
    public function version(Request $request, string $version, string $action)
    {
        $etat = Php::etat();
        abort_unless(isset($etat['versions'][$version], Php::ACTIONS[$action]), 404);
        if (Php::enCours($etat)) {
            return back()->with('toast_erreur', 'Une autre action PHP est déjà en cours : attendez qu’elle finisse.');
        }
        $v = $etat['versions'][$version];
        if ($action === 'retirer' && ($version === ($etat['panneau'] ?? '8.4') || ! empty($v['sites']))) {
            return back()->with('toast_erreur', 'PHP '.$version.' sert encore ('.($v['sites'] ? implode(', ', $v['sites']) : 'au panneau').') : il reste.');
        }
        if (($action === 'installer') === (bool) $v['installee']) {
            return back()->with('toast_erreur', $v['installee'] ? 'PHP '.$version.' est déjà installé.' : 'PHP '.$version.' n’est pas installé.');
        }

        return $this->longue($request, ['action' => Php::ACTIONS[$action], 'version' => $version],
            ['installer' => 'installe', 'mettre-a-jour' => 'met à jour', 'retirer' => 'retire'][$action].' PHP '.$version);
    }

    /** Ajouter une extension (paquet php8.x-nom). */
    public function extension(Request $request, string $version)
    {
        $etat = Php::etat();
        $nom = (string) $request->input('nom');
        abort_unless(in_array($nom, $etat['versions'][$version]['installables'] ?? [], true), 404);
        if (Php::enCours($etat)) {
            return back()->with('toast_erreur', 'Une autre action PHP est déjà en cours : attendez qu’elle finisse.');
        }

        return $this->longue($request, ['action' => 'extension', 'version' => $version, 'nom' => $nom], 'installe l’extension '.$nom.' (PHP '.$version.')');
    }

    /** Activer ou couper une extension pour les sites. */
    public function module(Request $request, string $version, string $nom)
    {
        $ext = collect(Php::etat()['versions'][$version]['extensions'] ?? [])->firstWhere('nom', $nom);
        abort_unless($ext, 404);

        return $this->attendre($request, ['action' => 'module', 'version' => $version, 'nom' => $nom, 'etat' => $ext['active'] ? 'off' : 'on'],
            ($ext['active'] ? 'a coupé' : 'a activé').' l’extension '.$nom.' (PHP '.$version.')');
    }

    /** Les réglages communs : seulement ce qui change. */
    public function reglages(Request $request)
    {
        $etat = Php::etat();
        $actuel = $etat['versions'][$etat['panneau'] ?? '8.4']['ini'] ?? [];
        $regles = [];
        foreach (Php::INI as $cle => [$type, $min, $max]) {
            $regles[str_replace('.', '_', $cle)] = match ($type) {
                'interrupteur' => ['required', 'in:0,1'],
                'choix' => ['required', 'in:'.implode(',', array_keys($min))],
                default => ['required', 'integer', 'min:'.$min, 'max:'.$max],
            };
        }
        $d = $request->validateWithBag('php', $regles, ['integer' => 'Un nombre entier.', 'min' => 'Au moins :min.', 'max' => 'Au plus :max.']);
        if ((int) $d['post_max_size'] < (int) $d['upload_max_filesize']) {
            return back()->withInput()->withErrors(['post_max_size' => 'La taille d’un formulaire doit être au moins celle d’un fichier.'], 'php');
        }
        $changes = [];
        foreach (Php::INI as $cle => $r) {
            $v = $d[str_replace('.', '_', $cle)];
            if ((string) Php::valeur($cle, $actuel[$cle] ?? null) !== (string) $v) {
                $changes[$cle] = $r[0] === 'choix' ? $v : (int) $v;
            }
        }
        if (! $changes) {
            return redirect()->route('php')->with('toast', 'Rien n’a changé.');
        }

        return $this->attendre($request, ['action' => 'ini', 'valeurs' => $changes], 'a changé les réglages PHP : '.implode(', ', array_keys($changes)));
    }

    /** Une réserve PHP-FPM (les processus d'un site). */
    public function reserve(Request $request, string $version, string $nom)
    {
        abort_unless(collect(Php::etat()['versions'][$version]['reserves'] ?? [])->contains('nom', $nom), 404);
        $d = $request->validateWithBag('reserve-'.$version.'-'.$nom, [
            'pm' => ['required', 'in:ondemand,dynamic,static'],
            'max_children' => ['required', 'integer', 'min:1', 'max:200'],
            'max_requests' => ['required', 'integer', 'min:0', 'max:100000'],
            'timeout' => ['required', 'integer', 'min:0', 'max:3600'],
            'memoire' => ['nullable', 'integer', 'min:32', 'max:4096'],
            'envoi' => ['nullable', 'integer', 'min:1', 'max:1024'],
        ], ['integer' => 'Un nombre entier.', 'min' => 'Au moins :min.', 'max' => 'Au plus :max.']);

        return $this->attendre($request, ['action' => 'reserve', 'version' => $version, 'nom' => $nom] + array_map(fn ($x) => $x ?? '', $d),
            'a modifié la réserve PHP '.$nom.' (PHP '.$version.')');
    }

    /** L'éditeur d'un php.ini (sites ou ligne de commande). */
    public function fichier(Request $request, string $version, string $sapi)
    {
        $etat = Php::rafraichir(Php::etat(), $request->user());
        $f = Php::fichier($etat, $version, $sapi);
        abort_unless($f, 404);

        return view('php.fichier', ['etat' => $etat, 'version' => $version, 'sapi' => $sapi, 'f' => $f, 'lu' => Carbon::parse($etat['date'])]);
    }

    /** « Vérifier » (essai sur une copie, rien n'est changé) ou « Enregistrer ». */
    public function enregistrerFichier(Request $request, string $version, string $sapi)
    {
        abort_unless(Php::fichier(Php::etat(), $version, $sapi), 404);
        $d = $request->validate(['contenu' => ['required', 'string', 'max:'.Php::TAILLE_MAX], 'essai' => ['nullable', 'boolean']], [
            'contenu.required' => 'Le fichier est vide.', 'contenu.max' => 'Fichier trop long (300 Ko au plus).',
        ]);
        $contenu = str_replace(["\r\n", "\r"], "\n", $d['contenu']);
        $essai = (string) $request->input('essai', '1') !== '0';

        return $this->envoyerFichier($request, $version, $sapi, ['action' => 'fichier', 'version' => $version, 'sapi' => $sapi, 'contenu' => $contenu, 'essai' => $essai], $essai);
    }

    /** Remettre une version précédente (testée comme une modification). */
    public function remettreFichier(Request $request, string $version, string $sapi, string $id)
    {
        $f = Php::fichier(Php::etat(), $version, $sapi);
        abort_unless($f && collect($f['versions'] ?? [])->contains('id', $id), 404);

        return $this->envoyerFichier($request, $version, $sapi, ['action' => 'remettre_fichier', 'version' => $version, 'sapi' => $sapi, 'id' => $id], false);
    }

    private function envoyerFichier(Request $request, string $version, string $sapi, array $php, bool $essai)
    {
        $id = Reglages::deposer(['php' => $php], $request->user());
        if (! $id) {
            return back()->withInput()->with('toast_erreur', 'Le panneau n’a pas pu déposer la demande au serveur.');
        }
        $r = Reglages::attendre($id, (float) config('panneau.php.attente', 25));
        if (! $r) {
            return back()->withInput()->with('toast', 'Demande envoyée : le serveur la traite dans un instant.');
        }
        $message = implode(' ', (array) ($r['messages'] ?? []));
        if (empty($r['ok'])) {
            return back()->withInput()->withErrors(['contenu' => $message]);
        }
        if ($essai) {
            return back()->withInput()->with('toast', $message);
        }
        $this->alerter($request, (isset($php['id']) ? 'a remis une version précédente du' : 'a modifié le').' php.ini '.($sapi === 'fpm' ? 'des sites' : 'de la ligne de commande').' (PHP '.$version.')');

        return redirect()->route('php.fichier', [$version, $sapi])->with('toast', $message);
    }

    /** Demande courte : le panneau attend la réponse du serveur. */
    private function attendre(Request $request, array $php, string $quoi)
    {
        $id = Reglages::deposer(['php' => $php], $request->user());
        if (! $id) {
            return back()->with('toast_erreur', 'Le panneau n’a pas pu déposer la demande au serveur.');
        }
        $r = Reglages::attendre($id, (float) config('panneau.php.attente', 25));
        if (! $r) {
            return redirect()->route('php')->with('toast', 'Demande envoyée : le serveur l’applique dans un instant.');
        }
        if (! ($r['ok'] ?? false)) {
            return back()->withInput()->with('toast_erreur', implode(' ', (array) ($r['messages'] ?? ['Refusé.'])));
        }
        $this->alerter($request, $quoi);

        return redirect()->route('php')->with('toast', implode(' ', (array) $r['messages']));
    }

    /** Demande longue (apt) : la page suit la tâche et se recharge quand elle est finie. */
    private function longue(Request $request, array $php, string $quoi)
    {
        if (! Reglages::deposer(['php' => $php], $request->user())) {
            return back()->with('toast_erreur', 'Le panneau n’a pas pu déposer la demande au serveur.');
        }
        $this->alerter($request, $quoi);

        return redirect()->route('php')->with('toast', 'C’est parti : la page se met à jour toute seule quand c’est fini (quelques minutes).');
    }

    private function alerter(Request $request, string $quoi): void
    {
        Alerte::envoyer('🐘 <b>'.Alerte::e($request->user()->affiche()).'</b> '.Alerte::e($quoi).'.');
    }
}
