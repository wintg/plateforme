<?php

namespace App\Http\Controllers;

use App\Services\Alerte;
use App\Support\Adresses;
use App\Support\Dns;
use App\Support\Memoire;
use App\Support\Ssl;
use Illuminate\Http\Request;

/**
 * Trois pages qui partagent l'état ssl.json : Certificats SSL (sites), Certificat TLS du serveur, security.txt.
 * Voir App\Support\Ssl et la partie « SSL, TLS du serveur, security.txt » de wintg-reglages.
 */
class SslController extends Controller
{
    // ------------------------------------------------------------------ Certificats SSL des sites

    public function index(Request $request)
    {
        return view('ssl.index', ['etat' => Ssl::rafraichir(Ssl::etat(), $request->user())]);
    }

    public function renouveler(Request $request)
    {
        $d = $request->validate(['domaine' => ['required', 'string', 'max:253']]);
        abort_unless(collect(Ssl::etat()['certificats'] ?? [])->contains(fn ($c) => $c['domaine'] === $d['domaine'] && $c['origine'] !== 'Caddy (local)'), 404);

        return $this->resultat($request, ['action' => 'renouveler', 'domaine' => $d['domaine']], 'a renouvelé le certificat de '.$d['domaine'], 'ssl', 100);
    }

    public function perso(Request $request, string $site)
    {
        abort_unless(collect(Ssl::etat()['sites'] ?? [])->contains('site', $site), 404);
        $d = $request->validateWithBag('perso-'.$site, [
            'certificat' => ['required', 'string', 'max:20000'], 'cle' => ['required', 'string', 'max:10000'],
        ], ['certificat.required' => 'Collez le certificat (PEM).', 'cle.required' => 'Collez la clé privée (PEM).']);

        return $this->resultat($request, ['action' => 'perso', 'site' => $site, 'certificat' => $d['certificat'], 'cle' => $d['cle']],
            'a posé un certificat personnalisé sur '.$site, 'ssl', 45, 'perso-'.$site);
    }

    /** Certificat pour un nouveau domaine : le site « en préparation » est créé, Caddy obtient le certificat (renouvelé tout seul). */
    public function demander(Request $request)
    {
        $request->merge(['domaine' => strtolower(rtrim(trim((string) $request->input('domaine')), '.'))]);
        $d = $request->validateWithBag('demande', [
            'domaine' => ['required', 'string', 'max:253', 'regex:/^(?=.{4,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', 'not_regex:/^www\./'],
            'www' => ['required', 'in:0,1'],
        ], ['domaine.regex' => 'Un nom de domaine, comme exemple.com.', 'domaine.not_regex' => 'Sans www : cochez « avec www » à la place.']);
        $ici = (string) config('serveurs.nouveau.ip');
        $nos = collect(Dns::domaines() ?? [])->pluck('domaine');
        $principal = $nos->contains($d['domaine']);
        $parent = $principal ? null : $nos->first(fn ($p) => str_ends_with($d['domaine'], '.'.$p));
        if (! in_array($ici, Dns::adresses($d['domaine']), true)) {
            if (! $parent) {
                return back()->withInput()->withErrors(['domaine' => $d['domaine'].' ne pointe pas vers ce serveur : faites-le d’abord dans Administration DNS (bouton « Mettre sur ce serveur »).'], 'demande');
            }
            // Sous-domaine d'un de nos domaines : créé tout seul dans le DNS (A et AAAA), s'il n'existe pas déjà ailleurs
            $sous = substr($d['domaine'], 0, -strlen('.'.$parent));
            $zone = Dns::zone($parent);
            if ($zone === null) {
                return back()->withInput()->withErrors(['domaine' => 'Zone de '.$parent.' illisible chez Hostinger : réessayez.'], 'demande');
            }
            if (collect($zone)->contains(fn ($l) => $l['nom'] === $sous && in_array($l['type'], ['A', 'AAAA', 'CNAME', 'ALIAS'], true))) {
                return back()->withInput()->withErrors(['domaine' => $d['domaine'].' pointe déjà ailleurs : changez-le dans Administration DNS.'], 'demande');
            }
            foreach (['A' => $ici, 'AAAA' => config('serveurs.nouveau.ipv6')] as $type => $ip) {
                if ($ip && ($e = Dns::ecrireGroupe($parent, $sous, $type, 300, [$ip]))) {
                    return back()->withInput()->withErrors(['domaine' => 'DNS : '.$e], 'demande');
                }
            }
            \Illuminate\Support\Facades\Cache::forget('dns-a-'.$d['domaine']);
            sleep((int) config('panneau.ssl.pause_dns', 3)); // le temps que Hostinger publie le nom
        }

        // Pas de www pour un sous-domaine de nos domaines (www.boutique.exemple.com n'a pas de sens)
        return $this->resultat($request, ['action' => 'demander', 'domaine' => $d['domaine'], 'www' => ! $parent && $d['www'] === '1'],
            'a demandé un certificat pour '.$d['domaine'], 'ssl', 90, 'demande');
    }

    public function automatique(Request $request, string $site)
    {
        abort_unless(collect(Ssl::etat()['sites'] ?? [])->contains('site', $site), 404);

        return $this->resultat($request, ['action' => 'automatique', 'site' => $site], 'a remis le certificat automatique sur '.$site, 'ssl', 45);
    }


    // ------------------------------------------------------------------ Certificat TLS du serveur

    public function serveur(Request $request)
    {
        return view('ssl.serveur', [
            'etat' => Ssl::rafraichir(Ssl::etat(), $request->user()),
            'nom' => (string) config('serveurs.nouveau.internet', 'wintg.org'),
            'adresses' => Adresses::hostinger(),
        ]);
    }

    /**
     * Un seul nom : le serveur s'appelle wintg et répond sur Internet à wintg.org (le domaine du panneau). Les e-mails
     * s'annoncent wintg.org avec son certificat, et le nom inverse des adresses IP devient wintg.org (Hostinger).
     */
    public function unifier(Request $request)
    {
        $nom = (string) config('serveurs.nouveau.internet', 'wintg.org');
        [$ok, $message] = Ssl::demander(['action' => 'unifier', 'nom' => $nom], $request->user(), 45);
        if ($ok === false) {
            return back()->with('toast_erreur', $message);
        }
        $rates = [];
        foreach (Adresses::hostinger() as $adresse => $h) {
            if (($h['ptr'] ?? null) !== $nom && ! empty($h['id']) && ($e = Adresses::changerNomInverse((int) $h['id'], $nom))) {
                $rates[] = $adresse.' : '.$e;
            }
        }
        Alerte::envoyer('🔒 <b>'.Alerte::e($request->user()->affiche()).'</b> a mis le serveur à un seul nom : <b>'.Alerte::e($nom).'</b> (e-mails, certificat, nom inverse).');

        return redirect()->route('ssl.serveur')->with($rates ? 'toast_erreur' : 'toast', $rates ? 'Nom inverse non changé : '.implode(' · ', $rates) : $message.' Nom inverse des adresses IP : '.$nom.'.');
    }

    public function protocoles(Request $request)
    {
        $d = $request->validate(['minimum' => ['required', 'in:1.2,1.3']]);

        return $this->resultat($request, ['action' => 'protocoles', 'minimum' => $d['minimum']], 'a réglé TLS '.$d['minimum'].' au moins pour les e-mails', 'ssl.serveur');
    }

    // ------------------------------------------------------------------ security.txt

    public function securite(Request $request)
    {
        $etat = Ssl::rafraichir(Ssl::etat(), $request->user());

        return view('ssl.securite', ['etat' => $etat, 'rapport' => Ssl::rapport(), 'conf' => $etat['securite_txt']['config'] ?? []]);
    }

    public function enregistrerSecurite(Request $request)
    {
        $request->merge(['contact' => array_values(array_filter(array_map('trim', (array) $request->input('contact', [])), 'strlen'))]);
        $d = $request->validateWithBag('securite', [
            'contact' => ['required', 'array', 'min:1', 'max:4'],
            'contact.*' => ['string', 'max:300', 'regex:/^(mailto:[^\s@]+@[^\s@]+\.[a-z]{2,}|tel:\+?[0-9 ]{6,20}|https:\/\/\S{3,300})$/i'],
            'expire' => ['required', 'date', 'after:today', 'before_or_equal:'.now()->addYear()->toDateString()],
            'langues' => ['nullable', 'string', 'max:40', 'regex:/^[a-z]{2,3}(-[A-Za-z]{2,4})?(\s*,\s*[a-z]{2,3}(-[A-Za-z]{2,4})?){0,5}$/'],
            'politique' => ['nullable', 'url:https', 'max:300'], 'remerciements' => ['nullable', 'url:https', 'max:300'],
            'chiffrement' => ['nullable', 'url:https', 'max:300'], 'recrutement' => ['nullable', 'url:https', 'max:300'],
            'auto' => ['nullable', 'in:0,1'],
        ], [
            'contact.required' => 'Au moins un contact.', 'contact.*.regex' => 'Contact : mailto:adresse, tel:+228… ou une page https://.',
            'expire.after' => 'La date doit être dans le futur.', 'expire.before_or_equal' => 'Moins d’un an (RFC 9116).',
            'url' => 'Une adresse https://.', 'langues.regex' => 'Des codes comme fr, en.',
        ]);
        $d['auto'] = (bool) ($d['auto'] ?? false);
        Memoire::oublier('securite-txt-rapport');

        return $this->resultat($request, ['action' => 'securite_txt', 'champs' => $d], 'a publié le security.txt', 'ssl.securite', 45, 'securite');
    }

    public function retirerSecurite(Request $request)
    {
        Memoire::oublier('securite-txt-rapport');

        return $this->resultat($request, ['action' => 'retirer_securite_txt'], 'a retiré le security.txt', 'ssl.securite');
    }

    // ------------------------------------------------------------------ commun

    private function resultat(Request $request, array $ssl, string $quoi, string $route, ?float $attente = null, ?string $sac = null)
    {
        [$ok, $message] = Ssl::demander($ssl, $request->user(), $attente);
        if ($ok === false) {
            return $sac ? back()->withInput()->withErrors(['champ' => $message], $sac) : back()->with('toast_erreur', $message);
        }
        if ($ok) {
            Alerte::envoyer('🔒 <b>'.Alerte::e($request->user()->affiche()).'</b> '.Alerte::e($quoi).'.');
        }

        return redirect()->route($route)->with('toast', $message);
    }
}
