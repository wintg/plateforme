<?php

namespace App\Http\Controllers;

use App\Services\Alerte;
use App\Support\Adresses;
use App\Support\Dns;
use App\Support\Pdns;
use App\Support\ServeursNoms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Serveurs de noms (l'équivalent de « Serveurs de noms » de DirectAdmin) : les nôtres (ns1/ns2.wintg.group, PowerDNS ici,
 * zones copiées de Hostinger) et ceux de Hostinger qu'utilisent les domaines. Le changement des serveurs d'un domaine
 * se fait depuis sa page d'Administration DNS (route ns.modifier).
 */
class ServeursNomsController extends Controller
{
    public function index()
    {
        return view('ns.index', [
            'serveurs' => ServeursNoms::serveurs(),
            'pdns' => Pdns::etat(),
            'copie' => Pdns::derniereCopie(),
            'installe' => Pdns::client() !== null,
        ]);
    }

    /** « Copier maintenant » : toutes les zones de Hostinger vers nos serveurs. */
    public function copier(Request $request)
    {
        $b = Pdns::copierTout(true);
        Cache::forget('ns-serveurs');
        if ($b['erreurs']) {
            return redirect()->route('ns')->with('toast_erreur', $b['zones'].' zone(s) copiée(s), '.count($b['erreurs']).' en erreur : '.collect($b['erreurs'])->map(fn ($e, $d) => $d.' ('.$e.')')->first());
        }

        return redirect()->route('ns')->with('toast', $b['zones'].' zone(s) copiée(s) sur nos serveurs de noms.');
    }

    public function modifier(Request $request, string $domaine)
    {
        abort_unless(Dns::connu($domaine), 404);
        $champs = ['ns1', 'ns2', 'ns3', 'ns4'];
        foreach ($champs as $c) {
            $request->merge([$c => strtolower(rtrim(trim((string) $request->input($c)), '.'))]);
        }
        $hote = 'regex:/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/';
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
                return $this->refus('« '.$s.' » n’existe pas : vérifiez l’orthographe.');
            }
        }
        $avant = ServeursNoms::declares($domaine);
        if ($avant === $serveurs) {
            return redirect()->route('dns.domaine', $domaine)->with('toast', 'Rien n’a changé.');
        }
        // Vers nos serveurs : la zone est d'abord recopiée de Hostinger, pour être à jour à la seconde près
        if (collect($serveurs)->contains(fn ($s) => ServeursNoms::estNotre($s)) && ($e = Pdns::copier($domaine, true))) {
            return $this->refus('La copie de la zone sur nos serveurs a échoué : '.$e);
        }
        // Chaque nouveau serveur doit déjà connaître la zone du domaine (chez Hostinger, chaque domaine a SA paire)
        foreach ($serveurs as $s) {
            $connait = ServeursNoms::connaitZone($s, $domaine);
            if ($connait === false) {
                return $this->refus('« '.$s.' » ne connaît pas la zone de '.Dns::lisible($domaine).' : le domaine serait coupé.');
            }
            if ($connait === null) {
                return $this->refus('Impossible de joindre « '.$s.' » pour vérifier : réessayez dans un instant.');
            }
        }
        if ($e = ServeursNoms::changer($domaine, $serveurs)) {
            return $this->refus($e);
        }
        Alerte::envoyer('🧭 <b>'.Alerte::e($request->user()->affiche()).'</b> a changé les serveurs de noms de <b>'.Alerte::e($domaine).'</b> : '
            .Alerte::e(implode(', ', $serveurs)).' (avant : '.Alerte::e(implode(', ', $avant) ?: '?').').');

        return redirect()->route('dns.domaine', $domaine)->with('toast', 'Serveurs de noms changés : le monde entier suit en quelques heures (jusqu’à 48 h).');
    }

    private function refus(string $message)
    {
        return back()->withInput()->withErrors(['ns1' => $message], 'ns');
    }
}
