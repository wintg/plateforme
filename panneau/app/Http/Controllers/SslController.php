<?php

namespace App\Http\Controllers;

use App\Services\Alerte;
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

    public function automatique(Request $request, string $site)
    {
        abort_unless(collect(Ssl::etat()['sites'] ?? [])->contains('site', $site), 404);

        return $this->resultat($request, ['action' => 'automatique', 'site' => $site], 'a remis le certificat automatique sur '.$site, 'ssl', 45);
    }

    public function email(Request $request)
    {
        $d = $request->validateWithBag('email', ['email' => ['required', 'email:rfc', 'max:120']], ['email' => 'Une adresse e-mail.']);

        return $this->resultat($request, ['action' => 'email', 'email' => $d['email']], 'a changé l’adresse des avis Let’s Encrypt', 'ssl');
    }

    // ------------------------------------------------------------------ Certificat TLS du serveur

    public function serveur(Request $request)
    {
        $etat = Ssl::rafraichir(Ssl::etat(), $request->user());
        $domaines = collect(Dns::domaines() ?? [])->pluck('domaine');
        $suggestion = $etat['serveur']['nom'] ?? (($etat['serveur']['hote'] ?? 'wintg').'.wintg.org');

        return view('ssl.serveur', ['etat' => $etat, 'suggestion' => $suggestion, 'domaines' => $domaines]);
    }

    /** Nom complet du serveur : l'enregistrement DNS est créé chez Hostinger s'il manque, puis le certificat est demandé. */
    public function nom(Request $request)
    {
        $request->merge(['nom' => strtolower(rtrim(trim((string) $request->input('nom')), '.'))]);
        $d = $request->validateWithBag('nom', ['nom' => ['required', 'string', 'max:253', 'regex:/^(?=.{4,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/']],
            ['nom.regex' => 'Un nom complet, comme wintg.wintg.org.']);
        $nom = strtolower($d['nom']);
        // Sous un de nos domaines : A et AAAA posés chez Hostinger s'ils ne pointent pas déjà ici
        $parent = Dns::connu($nom) ? $nom : collect(Dns::domaines() ?? [])->pluck('domaine')->first(fn ($p) => str_ends_with($nom, '.'.$p));
        $ip4 = (string) config('serveurs.nouveau.ip');
        if ($parent && ! in_array($ip4, \App\Support\Adresses::resout($nom, 4), true)) {
            $sous = $nom === $parent ? '@' : substr($nom, 0, -strlen('.'.$parent));
            foreach (['A' => $ip4, 'AAAA' => config('serveurs.nouveau.ipv6')] as $type => $ip) {
                if ($ip && ($e = Dns::ecrireGroupe($parent, $sous, $type, 300, [$ip]))) {
                    return back()->withInput()->withErrors(['nom' => 'DNS : '.$e], 'nom');
                }
            }
            \Illuminate\Support\Facades\Cache::forget('ip-resout-4-'.$nom);
            sleep((int) config('panneau.ssl.pause_dns', 3)); // le temps que Hostinger publie le nom
        }

        return $this->resultat($request, ['action' => 'nom', 'nom' => $nom], 'a donné le nom '.$nom.' au serveur (certificat TLS)', 'ssl.serveur', 90, 'nom');
    }

    public function postfix(Request $request)
    {
        return $this->resultat($request, ['action' => 'postfix'], 'a branché le certificat du serveur sur les e-mails', 'ssl.serveur');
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
