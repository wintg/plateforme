<?php

namespace App\Http\Controllers;

use App\Services\Alerte;
use App\Support\Adresses;
use App\Support\Dns;
use App\Support\ServeursNoms;
use Illuminate\Http\Request;

/**
 * Serveurs de noms (l'équivalent de « Serveurs de noms » de DirectAdmin) : les serveurs DNS déclarés pour chaque
 * domaine chez Hostinger, et leur changement (chaque serveur tapé doit exister, sinon le domaine tomberait).
 */
class ServeursNomsController extends Controller
{
    public function index()
    {
        return view('ns.index', ['domaines' => Dns::domaines() === null ? null : ServeursNoms::liste()]);
    }

    public function modifier(Request $request, string $domaine)
    {
        abort_unless(Dns::connu($domaine), 404);
        $champs = ['ns1', 'ns2', 'ns3', 'ns4'];
        foreach ($champs as $c) {
            $request->merge([$c => strtolower(rtrim(trim((string) $request->input($c)), '.'))]);
        }
        $hote = 'regex:/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/';
        $request->merge(['domaine' => $domaine]);
        $d = $request->validateWithBag('ns', [
            'ns1' => ['required', 'string', $hote], 'ns2' => ['required', 'string', $hote, 'different:ns1'],
            'ns3' => ['nullable', 'string', $hote], 'ns4' => ['nullable', 'string', $hote],
        ], [
            'ns1.required' => 'Il faut au moins deux serveurs de noms.', 'ns2.required' => 'Il faut au moins deux serveurs de noms.',
            'ns2.different' => 'Les deux premiers serveurs doivent être différents.',
            'regex' => 'Un nom complet, comme ns1.dns-parking.com.',
        ]);
        $serveurs = array_values(array_unique(array_filter(array_map(fn ($c) => $d[$c] ?? '', $champs))));
        // Chaque serveur doit exister : une faute de frappe couperait le site et les e-mails du domaine
        foreach ($serveurs as $s) {
            if (! Adresses::resout($s, 4) && ! Adresses::resout($s, 6)) {
                return back()->withInput()->withErrors(['ns1' => '« '.$s.' » n’existe pas : vérifiez l’orthographe.'], 'ns');
            }
        }
        $avant = collect(ServeursNoms::liste())->firstWhere('domaine', $domaine)['serveurs'] ?? [];
        if ($avant === $serveurs) {
            return redirect()->route('ns')->with('toast', 'Rien n’a changé.');
        }
        // Chaque nouveau serveur doit déjà connaître la zone du domaine (chez Hostinger, chaque domaine a SA paire)
        foreach ($serveurs as $s) {
            $connait = ServeursNoms::connaitZone($s, $domaine);
            if ($connait === false) {
                return back()->withInput()->withErrors(['ns1' => '« '.$s.' » ne connaît pas la zone de '.Dns::lisible($domaine).' : le domaine serait coupé.'], 'ns');
            }
            if ($connait === null) {
                return back()->withInput()->withErrors(['ns1' => 'Impossible de joindre « '.$s.' » pour vérifier : réessayez dans un instant.'], 'ns');
            }
        }
        if ($e = ServeursNoms::changer($domaine, $serveurs)) {
            return back()->withInput()->withErrors(['ns1' => $e], 'ns');
        }
        Alerte::envoyer('🧭 <b>'.Alerte::e($request->user()->affiche()).'</b> a changé les serveurs de noms de <b>'.Alerte::e($domaine).'</b> : '
            .Alerte::e(implode(', ', $serveurs)).' (avant : '.Alerte::e(implode(', ', $avant) ?: '?').').');

        return redirect()->route('ns')->with('toast', 'Serveurs de noms de '.Dns::lisible($domaine).' changés : le monde entier suit en quelques heures (jusqu’à 48 h).');
    }
}
