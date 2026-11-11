<?php

namespace App\Http\Controllers;

use App\Services\Alerte;
use App\Support\Httpd;
use App\Support\Reglages;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Configuration httpd (l'équivalent de « Configuration HTTPD personnalisée » de DirectAdmin) : les sites de Caddy,
 * leur configuration modifiable, vérifiée et testée par le serveur, avec les versions précédentes à remettre.
 */
class HttpdController extends Controller
{
    public function index()
    {
        $etat = Httpd::etat();

        return view('httpd.index', [
            'etat' => $etat,
            'sites' => Httpd::sites($etat),
            'lu' => $etat ? Carbon::parse($etat['date']) : null,
        ]);
    }

    public function afficher(string $site)
    {
        $etat = Httpd::etat();
        $s = Httpd::site($site, $etat);
        abort_unless($s, 404);

        return view('httpd.site', [
            's' => $s, 'etat' => $etat, 'lu' => Carbon::parse($etat['date']),
            'jetons' => Httpd::jetons($s, (array) (Reglages::etat()['infos']['php'] ?? [])),
        ]);
    }

    /** « Vérifier » (essai, rien n'est changé) ou « Enregistrer ». */
    public function enregistrer(Request $request, string $site)
    {
        abort_unless(Httpd::site($site), 404);
        $d = $request->validate([
            'contenu' => ['required', 'string', 'max:'.Httpd::TAILLE_MAX],
            'essai' => ['nullable', 'boolean'],
        ], [
            'contenu.required' => 'La configuration est vide.',
            'contenu.max' => 'Configuration trop longue (48 Ko au plus).',
        ]);
        $contenu = str_replace(["\r\n", "\r"], "\n", $d['contenu']);
        if (strlen($contenu) > Httpd::TAILLE_MAX) {
            throw ValidationException::withMessages(['contenu' => 'Configuration trop longue (48 Ko au plus).']);
        }
        if ($refus = Httpd::gardes($contenu)) {
            throw ValidationException::withMessages(['contenu' => 'Refusé : '.$refus[0].'.']);
        }
        // Seul « Enregistrer » (essai = 0) applique ; sinon c'est une simple vérification
        $essai = (string) $request->input('essai', '1') !== '0';

        return $this->envoyer($request, $site, ['site' => $site, 'contenu' => $contenu, 'essai' => $essai], $essai);
    }

    /** Remettre une version précédente (elle repasse par les mêmes vérifications). */
    public function restaurer(Request $request, string $site, string $version)
    {
        $s = Httpd::site($site);
        abort_unless($s && collect($s['versions'] ?? [])->contains('id', $version), 404);

        return $this->envoyer($request, $site, ['site' => $site, 'version' => $version], false);
    }

    private function envoyer(Request $request, string $site, array $demande, bool $essai)
    {
        $moi = $request->user();
        $id = Reglages::deposer(['httpd' => $demande], $moi);
        if (! $id) {
            return back()->withInput()->with('toast_erreur', 'Le serveur ne reçoit pas encore les demandes (installation à faire).');
        }
        $r = Reglages::attendre($id, (float) config('panneau.httpd.attente', 45));
        if (! $r) {
            return back()->withInput()->with('toast', 'Demande envoyée : le serveur la traite dans un instant.');
        }
        $message = implode(' · ', array_slice((array) ($r['messages'] ?? []), 0, 2));
        if (empty($r['ok'])) {
            return back()->withInput()->withErrors(['contenu' => $message]);
        }
        if ($essai) {
            return back()->withInput()->with('toast', $message);
        }
        Alerte::envoyer('🌐 <b>'.Alerte::e($moi->affiche()).'</b> a '.(isset($demande['version']) ? 'remis une version précédente de' : 'modifié')
            .' la configuration httpd de <b>'.Alerte::e($site).'</b>.');

        return redirect()->route('httpd.site', $site)->with('toast', $message);
    }
}
