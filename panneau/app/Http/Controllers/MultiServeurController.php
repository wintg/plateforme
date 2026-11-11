<?php

namespace App\Http\Controllers;

use App\Services\Alerte;
use App\Support\MultiServeur;
use App\Support\Pdns;
use Illuminate\Http\Request;

/**
 * Configuration multi-serveur (« Multi Server Setup » de DirectAdmin) : les serveurs liés reçoivent la copie de nos
 * zones DNS, pour pouvoir répondre si celui-ci tombe. Voir App\Support\MultiServeur.
 */
class MultiServeurController extends Controller
{
    public function index()
    {
        return view('multi.index', [
            'serveurs' => MultiServeur::liste(),
            'etats' => MultiServeur::etats(),
            'pdns' => Pdns::etat(),
            'ici' => config('serveurs.nouveau'),
        ]);
    }

    public function ajouter(Request $request)
    {
        $request->merge(['nom' => trim((string) $request->input('nom')), 'ip4' => trim((string) $request->input('ip4')), 'ip6' => strtolower(trim((string) $request->input('ip6')))]);
        $publique = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        $d = $request->validateWithBag('multi', [
            'nom' => ['required', 'string', 'max:40', 'regex:/^[\w À-ÿ\'.,()-]+$/u'],
            'ip4' => ['nullable', 'required_without:ip6', fn ($a, $v, $echec) => $v && ! filter_var($v, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | $publique) ? $echec('Une adresse IPv4 publique, comme 203.0.113.10.') : null],
            'ip6' => ['nullable', fn ($a, $v, $echec) => $v && ! filter_var($v, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 | $publique) ? $echec('Une adresse IPv6 publique.') : null],
            'zones' => ['required', 'in:0,1'],
        ], [
            'nom.required' => 'Donnez un nom au serveur (par exemple wintg-2).', 'nom.regex' => 'Lettres, chiffres, espaces et - seulement.',
            'ip4.required_without' => 'Il faut au moins une adresse IP.',
        ]);
        $ip6 = $d['ip6'] ? inet_ntop(inet_pton($d['ip6'])) : null;
        if (in_array($d['ip4'], [config('serveurs.nouveau.ip')], true) || ($ip6 && $ip6 === config('serveurs.nouveau.ipv6'))) {
            return $this->refus('C’est l’adresse de ce serveur : ajoutez un AUTRE serveur.');
        }
        $liste = MultiServeur::liste();
        if (count($liste) >= MultiServeur::MAX) {
            return $this->refus('Pas plus de '.MultiServeur::MAX.' serveurs liés.');
        }
        foreach ($liste as $s) {
            if (($d['ip4'] && $s['ip4'] === $d['ip4']) || ($ip6 && $s['ip6'] === $ip6)) {
                return $this->refus('Ce serveur est déjà dans la liste ('.$s['nom'].').');
            }
        }
        $liste[] = ['id' => MultiServeur::nouvelId(), 'nom' => $d['nom'], 'ip4' => $d['ip4'] ?: null, 'ip6' => $ip6,
            'zones' => $d['zones'] === '1', 'le' => now()->timestamp, 'par' => $request->user()->affiche()];
        if ($e = MultiServeur::enregistrer($liste, $request->user())) {
            return $this->refus($e);
        }
        $this->alerter($request, 'a lié le serveur <b>'.Alerte::e($d['nom']).'</b> ('.Alerte::e(implode(', ', array_filter([$d['ip4'], $ip6]))).')'
            .($d['zones'] === '1' ? ' : il reçoit la copie des zones DNS' : ''));

        return redirect()->route('multi')->with('toast', $this->fini('Serveur '.$d['nom'].' ajouté.'));
    }

    public function basculer(Request $request, string $id)
    {
        $liste = MultiServeur::liste();
        $i = collect($liste)->search(fn ($s) => $s['id'] === $id);
        abort_if($i === false, 404);
        $liste[$i]['zones'] = ! ($liste[$i]['zones'] ?? false);
        if ($e = MultiServeur::enregistrer($liste, $request->user())) {
            return redirect()->route('multi')->with('toast_erreur', $e);
        }
        $this->alerter($request, ($liste[$i]['zones'] ? 'a activé' : 'a coupé').' la copie des zones vers <b>'.Alerte::e($liste[$i]['nom']).'</b>');

        return redirect()->route('multi')->with('toast', $this->fini($liste[$i]['zones'] ? 'Copie des zones activée.' : 'Copie des zones coupée.'));
    }

    public function retirer(Request $request, string $id)
    {
        $liste = MultiServeur::liste();
        $s = collect($liste)->firstWhere('id', $id);
        abort_unless($s, 404);
        if ($e = MultiServeur::enregistrer(collect($liste)->reject(fn ($x) => $x['id'] === $id)->values()->all(), $request->user())) {
            return redirect()->route('multi')->with('toast_erreur', $e);
        }
        $this->alerter($request, 'a retiré le serveur lié <b>'.Alerte::e($s['nom']).'</b>');

        return redirect()->route('multi')->with('toast', $this->fini('Serveur '.$s['nom'].' retiré.'));
    }

    private function fini(string $texte): string
    {
        return MultiServeur::$enAttente ? $texte.' Le serveur l’applique dans un instant.' : $texte;
    }

    private function refus(string $message)
    {
        return back()->withInput()->withErrors(['nom' => $message], 'multi');
    }

    private function alerter(Request $request, string $html): void
    {
        Alerte::envoyer('🔗 <b>'.Alerte::e($request->user()->affiche()).'</b> '.$html.'.');
    }
}
