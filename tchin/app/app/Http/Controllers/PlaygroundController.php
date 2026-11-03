<?php

namespace App\Http\Controllers;

use App\Models\ApiApp;
use App\Models\User;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Le playground de l'API Tchin (demo.tchin.tech, 3 nov. 2026, à la place de l'ancienne boutique de démonstration) :
 * le développeur envoie de vrais appels à l'API, ouvre la feuille, regarde arriver ses webhooks, vérifie une signature
 * et fait tester son propre serveur. Deux façons : connecté avec son compte Tchin (ses applications ; ses clés restent
 * ici, sur le serveur), ou avec l'application de démonstration (DEMO_API_PK / DEMO_API_SK, jamais montrées).
 *
 * TOUT EN MODE TEST : chaque création part avec "env": "test", les versements directs (argent réel, pas de mode test)
 * ne partent jamais d'ici, une annulation n'est faite que sur ce qui est en mode test. Avec la démonstration, chacun
 * ne lit que ce qu'il a créé lui-même (session) : les essais des autres visiteurs restent invisibles.
 */
class PlaygroundController extends Controller
{
    /** Le secret public qui signe « Tester mon serveur » en mode démonstration (ce n'est pas une vraie clé). */
    public const SECRET_DEMO = 'tchin_sk_playground_demo';

    private const ARGENT_REEL = 'Ce point d’entrée envoie de l’argent réel : il n’a pas de mode test, il ne part donc jamais du playground. Essayez-le depuis votre serveur, avec un petit montant vers votre propre numéro.';

    /** Les appels possibles. corps : l'exemple ; creation : "env": "test" forcé ; feuille : ce qu'ouvre la réponse. */
    public const APPELS = [
        'paiement.creer' => ['groupe' => 'Paiements', 'titre' => 'Créer un paiement', 'methode' => 'POST', 'chemin' => '/payments', 'creation' => true,
            'corps' => ['amount' => 25000, 'description' => 'Wintg Cloud - pack Pro', 'callback_url' => '{boite}'],
            'feuille' => ['pay', 'token'], 'memo' => ['token' => 'token'], 'doc' => 'paiements',
            'texte' => 'Crée un paiement et rend son token. Ensuite, ouvrez la feuille : vous payez comme un client.'],
        'paiement.etat' => ['groupe' => 'Paiements', 'titre' => 'L’état d’un paiement', 'methode' => 'GET', 'chemin' => '/payments/{token}/status', 'doc' => 'paiements#etat',
            'texte' => 'Lit l’état d’un paiement à la source : c’est lui qui fait foi, avec le webhook.'],
        'moyens' => ['groupe' => 'Paiements', 'titre' => 'Les moyens ouverts', 'methode' => 'GET', 'chemin' => '/methods', 'requete' => ['for' => ''], 'doc' => 'moyens#methods',
            'texte' => 'Les réseaux de chaque pays, les cryptos, leurs tarifs et les réglages de l’application. for : payout ou subscription.'],
        'abo.creer' => ['groupe' => 'Abonnements', 'titre' => 'Créer un abonnement', 'methode' => 'POST', 'chemin' => '/subscriptions', 'creation' => true,
            'corps' => ['plan_name' => 'Wintg Meet Business', 'amount' => 10000, 'interval' => 'monthly', 'external_ref' => 'client-42', 'callback_url' => '{boite}'],
            'feuille' => ['pay', 'token'], 'memo' => ['reference' => 'subscription.reference', 'token' => 'token'], 'doc' => 'abonnements',
            'texte' => 'Crée l’abonnement et rend le token de la première échéance, à ouvrir dans la feuille.'],
        'abo.liste' => ['groupe' => 'Abonnements', 'titre' => 'Lister les abonnements', 'methode' => 'GET', 'chemin' => '/subscriptions', 'requete' => ['status' => '', 'limit' => '20'], 'liste' => 'data', 'doc' => 'abonnements#lister',
            'texte' => 'Vos abonnements, du plus récent au plus ancien. status : pending, active, past_due, cancelled ou expired.'],
        'abo.voir' => ['groupe' => 'Abonnements', 'titre' => 'Un abonnement', 'methode' => 'GET', 'chemin' => '/subscriptions/{reference}', 'doc' => 'abonnements#objet',
            'texte' => 'L’abonnement, son état et sa prochaine échéance.'],
        'abo.echeances' => ['groupe' => 'Abonnements', 'titre' => 'Ses échéances', 'methode' => 'GET', 'chemin' => '/subscriptions/{reference}/charges', 'doc' => 'abonnements#lister',
            'texte' => 'Chaque échéance, payée ou non, et chaque essai.'],
        'abo.resilier' => ['groupe' => 'Abonnements', 'titre' => 'Résilier', 'methode' => 'POST', 'chemin' => '/subscriptions/{reference}/cancel',
            'corps' => ['reason' => 'Essai du playground'], 'verifier' => ['/subscriptions/{reference}', 'subscription.mode'], 'doc' => 'abonnements#resilier',
            'texte' => 'Résilie l’abonnement : plus aucune demande ne part au client.'],
        'recevoir.creer' => ['groupe' => 'Recevoir', 'titre' => 'Créer un versement', 'methode' => 'POST', 'chemin' => '/payouts/links', 'creation' => true,
            'corps' => ['amount' => 15000, 'title' => 'Vos gains WG-1042', 'external_ref' => 'WG-1042', 'callback_url' => '{boite}'],
            'feuille' => ['receive', 'token'], 'memo' => ['token' => 'token'], 'doc' => 'recevoir',
            'texte' => 'Crée un versement au choix du client. Ouvrez la feuille Recevoir : vous choisissez où recevoir.'],
        'recevoir.etat' => ['groupe' => 'Recevoir', 'titre' => 'L’état d’un versement', 'methode' => 'GET', 'chemin' => '/payouts/links/{token}', 'doc' => 'recevoir#suivre',
            'texte' => 'Où en est le versement, et où l’argent est parti.'],
        'recevoir.annuler' => ['groupe' => 'Recevoir', 'titre' => 'Annuler un versement', 'methode' => 'POST', 'chemin' => '/payouts/links/{token}/cancel',
            'verifier' => ['/payouts/links/{token}', 'payout.mode'], 'doc' => 'recevoir#suivre',
            'texte' => 'Annule le versement, tant que le client n’a pas retiré.'],
        'direct.mobile' => ['groupe' => 'Versements directs', 'titre' => 'Vers un numéro', 'methode' => 'POST', 'chemin' => '/disburse/initiate', 'interdit' => self::ARGENT_REEL,
            'corps' => ['account_alias' => '90112233', 'amount' => 5000, 'withdraw_mode' => 't-money-togo', 'callback_url' => '{boite}'], 'doc' => 'versements-directs',
            'texte' => 'Prépare un versement vers un numéro Mobile Money, puis disburse/submit l’envoie.'],
        'direct.crypto' => ['groupe' => 'Versements directs', 'titre' => 'Vers une adresse crypto', 'methode' => 'POST', 'chemin' => '/payouts/crypto', 'interdit' => self::ARGENT_REEL,
            'corps' => ['currency' => 'USDT', 'address' => 'T…', 'amount' => 50, 'reference' => 'gain-0042', 'callback_url' => '{boite}'], 'doc' => 'versements-directs#crypto',
            'texte' => 'Envoie de la crypto depuis votre solde ; la même reference n’envoie qu’une fois.'],
        'kyc.creer' => ['groupe' => 'Identité', 'titre' => 'Créer une vérification', 'methode' => 'POST', 'chemin' => '/kyc/verifications', 'creation' => true,
            'corps' => ['reference' => 'client-42', 'callback_url' => '{boite}'], 'feuille' => ['kyc', 'data.id'], 'memo' => ['id' => 'data.id'], 'doc' => 'kyc',
            'texte' => 'Crée une vérification d’identité (gratuite en test). Ouvrez la fenêtre : sur ordinateur, un code QR à scanner.'],
        'kyc.voir' => ['groupe' => 'Identité', 'titre' => 'Le résultat', 'methode' => 'GET', 'chemin' => '/kyc/verifications/{id}', 'doc' => 'kyc#resultat',
            'texte' => 'Où en est la vérification, et le verdict.'],
        'caisse.ecrans' => ['groupe' => 'Caisse', 'titre' => 'Vos écrans clients', 'methode' => 'GET', 'chemin' => '/terminals', 'doc' => 'caisse#ecrans',
            'texte' => 'Les écrans clients associés à votre compte (comptes Business vérifiés).'],
        'caisse.creer' => ['groupe' => 'Caisse', 'titre' => 'Payer en caisse', 'methode' => 'POST', 'chemin' => '/terminal/payments', 'creation' => true,
            'corps' => ['terminal_id' => 'ecr_…', 'amount' => 2500, 'reference' => 'Ticket 0042', 'callback_url' => '{boite}'], 'memo' => ['id' => 'data.id'], 'doc' => 'caisse#creer',
            'texte' => 'Envoie un montant à un écran client. En test, l’écran propose « Simuler : payé / refusé ».'],
        'caisse.voir' => ['groupe' => 'Caisse', 'titre' => 'L’état en caisse', 'methode' => 'GET', 'chemin' => '/terminal/payments/{id}', 'doc' => 'caisse#suivre',
            'texte' => 'Où en est le paiement en caisse.'],
        'caisse.annuler' => ['groupe' => 'Caisse', 'titre' => 'Annuler en caisse', 'methode' => 'POST', 'chemin' => '/terminal/payments/{id}/cancel',
            'verifier' => ['/terminal/payments/{id}', 'data.mode'], 'doc' => 'caisse#annuler',
            'texte' => 'Annule tant que le client n’a pas payé.'],
        'solde' => ['groupe' => 'Compte', 'titre' => 'Le solde', 'methode' => 'GET', 'chemin' => '/balance', 'doc' => 'versements-directs#solde',
            'texte' => 'Les soldes du compte, par pays et en crypto.'],
    ];

    // ------------------------------------------------------------------ la page

    public function index(Request $request)
    {
        $u = Auth::user();
        [$app, $demo] = $this->application($request);
        $apps = $u && ($u->kyc_status ?? '') === 'approved' ? ApiApp::where('user_id', $u->id)->orderBy('name')->get() : collect();
        $boite = $this->boite($request);
        $comptesTest = null;
        if ($u && ($u->kyc_status ?? '') === 'approved') {
            try {
                $comptesTest = \App\Services\LetouDev::lire($u, 'comptes_test');
            } catch (\Throwable $e) {
                $comptesTest = null;
            }
        }

        return view('playground.index', ['cfg' => [
            'appels' => collect(self::APPELS)->map(fn ($e, $cle) => [
                'cle' => $cle, 'groupe' => $e['groupe'], 'titre' => $e['titre'], 'methode' => $e['methode'], 'chemin' => $e['chemin'],
                'corps' => $e['corps'] ?? null, 'requete' => $e['requete'] ?? null, 'feuille' => $e['feuille'] ?? null, 'memo' => $e['memo'] ?? null,
                'interdit' => $e['interdit'] ?? null, 'doc' => 'https://doc.wintg.group/tchin/'.str_replace('#', '/#', $e['doc']), 'texte' => $e['texte'],
                'creation' => ! empty($e['creation']),
            ])->values(),
            'boite' => $boite, 'boiteUrl' => url('/w/'.$boite),
            'demo' => $demo, 'app' => $app ? ['id' => $app->id, 'nom' => $app->name, 'logo' => $app->logoUrl()] : null,
            'apps' => $apps->map(fn ($a) => ['id' => $a->id, 'nom' => $a->name, 'logo' => $a->logoUrl()])->values(),
            'compte' => $u ? ['nom' => $u->business_name ?: ($u->owner_name ?: $u->email), 'tchinId' => method_exists($u, 'tchinId') ? $u->tchinId() : null,
                'verifie' => ($u->kyc_status ?? '') === 'approved', 'photo' => method_exists($u, 'avatarUrl') ? $u->avatarUrl() : null] : null,
            'comptesTest' => $comptesTest,
            'secretDemo' => self::SECRET_DEMO,
            'routes' => ['envoyer' => route('pg.envoyer'), 'boite' => route('pg.boite'), 'vider' => route('pg.vider'), 'serveur' => route('pg.serveur'),
                'application' => route('pg.application'), 'sortir' => route('pg.sortir'), 'otp' => url('/auth/otp/request'), 'otpVerifier' => url('/auth/otp/verify'),
                'versTchin' => route('pg.vers-tchin'), 'poser' => route('pg.poser')],
        ]]);
    }

    public function application(Request $request): array
    {
        $u = Auth::user();
        $choix = $request->session()->get('pg_app', 'demo');
        if ($u && $choix !== 'demo' && ($u->kyc_status ?? '') === 'approved') {
            $app = ApiApp::where('user_id', $u->id)->whereKey((int) $choix)->first();
            if ($app && ! User::whereKey($u->id)->value('blocked')) {
                return [$app, false];
            }
        }

        return [ApiApp::where('public_key', (string) config('tchin.demo_pk'))->first(), true];
    }

    private function boite(Request $request): string
    {
        $b = (string) $request->session()->get('pg_boite', '');
        if (! preg_match('/^[a-z0-9]{24}$/', $b)) {
            $b = Str::lower(Str::random(24));
            $request->session()->put('pg_boite', $b);
        }

        return $b;
    }

    public function choisir(Request $request)
    {
        $choix = (string) $request->validate(['app' => 'required|string|max:20'])['app'];
        $u = Auth::user();
        if ($choix !== 'demo' && (! $u || ! ApiApp::where('user_id', $u->id)->whereKey((int) $choix)->exists())) {
            return response()->json(['ok' => false, 'message' => 'Application introuvable.'], 404);
        }
        $request->session()->put('pg_app', $choix);

        return response()->json(['ok' => true]);
    }

    // ------------------------------------------------------------------ la connexion (comme l'Académie)

    /** « Connecter mon compte » : tchin.tech/sso dit si la personne y est déjà connectée, et rend un jeton. */
    public function versTchin()
    {
        return redirect(rtrim((string) config('tchin.url', 'https://tchin.tech'), '/').'/sso?to='.urlencode('https://demo.tchin.tech/connexion/retour'));
    }

    public function retour(Request $request)
    {
        $jeton = (string) $request->query('sso', '');
        $charge = $jeton !== '' && $jeton !== 'none' ? \App\Support\PartnerToken::read($jeton) : null;
        $user = $charge && ! empty($charge['id']) ? User::find((int) $charge['id']) : null;
        if (! $user || $user->blocked) {
            return redirect('/?connexion=email'); // pas connecté sur tchin.tech : le code par e-mail
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/?connecte=1');
    }

    /** Après le code par e-mail : connecté aussi sur tchin.tech, par un passage éclair (jeton à usage unique, 2 min). */
    public function poserTchin(Request $request)
    {
        if (! Auth::check()) {
            return response()->json(['ok' => false, 'message' => 'Connectez-vous d’abord.'], 401);
        }
        $jeton = Str::random(48);
        Cache::put('sso-poser:'.$jeton, Auth::id(), now()->addMinutes(2));

        return response()->json(['ok' => true, 'redirect' => rtrim((string) config('tchin.url', 'https://tchin.tech'), '/').'/sso/poser?jeton='.$jeton.'&to='.urlencode('https://demo.tchin.tech/?connecte=1')]);
    }

    public function sortir(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    // ------------------------------------------------------------------ la console

    public function envoyer(Request $request)
    {
        $d = $request->validate(['cle' => 'required|string|max:40', 'params' => 'nullable|array', 'requete' => 'nullable|array', 'corps' => 'nullable|string|max:20000']);
        $e = self::APPELS[$d['cle']] ?? null;
        if (! $e) {
            return response()->json(['ok' => false, 'message' => 'Appel inconnu.'], 404);
        }
        if (! empty($e['interdit'])) {
            return response()->json(['ok' => false, 'message' => $e['interdit']], 403);
        }
        [$app, $demo] = $this->application($request);
        if (! $app) {
            return response()->json(['ok' => false, 'message' => 'L’application de démonstration n’est pas prête. Connectez votre compte Tchin pour utiliser vos applications.'], 503);
        }

        $crees = (array) $request->session()->get('pg_crees', []);
        $erreur = null;
        $chemin = preg_replace_callback('/\{(\w+)\}/', function ($m) use ($d, $demo, $crees, &$erreur) {
            $v = trim((string) (($d['params'] ?? [])[$m[1]] ?? ''));
            if (! preg_match('/^[A-Za-z0-9_\-]{3,64}$/', $v)) {
                $erreur = 'Renseignez '.$m[1].' (lettres, chiffres, « _ » ou « - »).';
            } elseif ($demo && ! in_array($v, $crees, true)) {
                $erreur = 'Avec l’application de démonstration, vous ne lisez que ce que vous avez créé ici. Créez d’abord l’opération, ou connectez votre compte.';
            }

            return rawurlencode($v);
        }, $e['chemin']);
        if ($erreur) {
            return response()->json(['ok' => false, 'message' => $erreur], 422);
        }
        $requete = collect($d['requete'] ?? [])->only(array_keys($e['requete'] ?? []))->map(fn ($v) => trim((string) $v))->filter(fn ($v) => $v !== '')->all();
        $url = rtrim((string) config('tchin.url', 'https://tchin.tech'), '/').'/api/v1'.$chemin.($requete ? '?'.http_build_query($requete) : '');

        $corps = null;
        if ($e['methode'] === 'POST') {
            $brut = trim((string) ($d['corps'] ?? ''));
            $corps = $brut === '' ? [] : json_decode($brut, true);
            if (! is_array($corps) || array_is_list($corps) && $corps !== []) {
                return response()->json(['ok' => false, 'message' => 'Le corps doit être un objet JSON valide : { "champ": valeur, … }.'], 422);
            }
            // Le playground ne fait QUE du test.
            if (! empty($e['creation'])) {
                $corps['env'] = 'test';
            }
        }

        $cles = ['TCHIN-PUBLIC-KEY' => $app->public_key, 'TCHIN-PRIVATE-KEY' => $app->secret_key, 'Accept' => 'application/json'];
        // Une annulation : seulement sur ce qui est en mode test.
        if (! empty($e['verifier'])) {
            $avant = Http::withHeaders($cles)->timeout(20)->get(rtrim((string) config('tchin.url', 'https://tchin.tech'), '/').'/api/v1'.$this->cheminVerif($e, $d));
            if (data_get($avant->json(), $e['verifier'][1]) !== 'test') {
                return response()->json(['ok' => false, 'message' => 'Le playground n’annule que ce qui est en mode test : une opération réelle s’annule depuis votre serveur ou votre compte Tchin.'], 403);
            }
        }

        // La boîte du visiteur reçoit les webhooks de cette application : elle sait avec quelle clé les vérifier.
        Cache::put('pg_boite_app:'.$this->boite($request), $app->id, now()->addDays(7));

        $t0 = microtime(true);
        try {
            $r = Http::withHeaders($cles)->timeout(45)->send($e['methode'], $url, $corps !== null ? ['json' => (object) $corps] : []);
        } catch (\Throwable $ex) {
            return response()->json(['ok' => false, 'message' => 'Tchin n’a pas répondu à temps. Réessayez.'], 504);
        }
        $duree = (int) round((microtime(true) - $t0) * 1000);
        $json = $r->json();

        // Ce que le visiteur a créé (démonstration : lui seul peut le relire) ; et la liste filtrée.
        foreach ((array) ($e['memo'] ?? []) as $chemin2) {
            $v = data_get($json, $chemin2);
            if (is_string($v) && $v !== '') {
                $crees[] = $v;
            }
        }
        $request->session()->put('pg_crees', array_slice(array_values(array_unique($crees)), -200));
        if ($demo && ! empty($e['liste']) && is_array($json) && is_array($json[$e['liste']] ?? null)) {
            $json[$e['liste']] = array_values(array_filter($json[$e['liste']], fn ($x) => in_array($x['reference'] ?? '', $crees, true)));
            $json['count'] = count($json[$e['liste']]);
        }

        return response()->json(['ok' => true, 'statut' => $r->status(), 'duree' => $duree, 'reponse' => $json ?? $r->body(),
            'envoye' => ['methode' => $e['methode'], 'url' => $url, 'corps' => $corps]]);
    }

    private function cheminVerif(array $e, array $d): string
    {
        return preg_replace_callback('/\{(\w+)\}/', fn ($m) => rawurlencode(trim((string) (($d['params'] ?? [])[$m[1]] ?? ''))), $e['verifier'][0]);
    }

    // ------------------------------------------------------------------ la boîte à webhooks

    public function boiteListe(Request $request)
    {
        $depuis = (int) $request->query('depuis', 0);
        $lignes = DB::table('playground_webhooks')->where('boite', $this->boite($request))->where('id', '>', $depuis)->orderByDesc('id')->limit(50)->get();

        return response()->json(['ok' => true, 'webhooks' => $lignes->map(fn ($w) => [
            'id' => $w->id, 'recu' => \Illuminate\Support\Carbon::parse($w->created_at)->toIso8601String(), 'signature' => $w->signature_ok === null ? null : (bool) $w->signature_ok,
            'entetes' => json_decode((string) $w->entetes, true), 'data' => json_decode((string) $w->donnees, true),
        ])->values()]);
    }

    public function vider(Request $request)
    {
        DB::table('playground_webhooks')->where('boite', $this->boite($request))->delete();

        return response()->json(['ok' => true]);
    }

    /** POST /w/{boite} : un webhook de Tchin (ou de n'importe qui) arrive. Gardé 3 jours, 200 par boîte au plus. */
    public function recevoir(Request $request, string $boite)
    {
        if (! preg_match('/^[a-z0-9]{24}$/', $boite) || strlen((string) $request->getContent()) > 65536) {
            return response()->json(['ok' => false], 400);
        }
        $data = $request->input('data');
        $data = is_array($data) ? $data : $request->all();
        $ok = null;
        $appId = Cache::get('pg_boite_app:'.$boite);
        $secret = $appId ? (string) ApiApp::whereKey($appId)->value('secret_key') : '';
        if ($secret !== '' && isset($data['signature'], $data['timestamp'])) {
            $ok = hash_equals(Payments::sign($data, (int) $data['timestamp'], $secret), (string) $data['signature']);
        }
        $entetes = collect(['Tchin-Signature', 'Tchin-Timestamp', 'Content-Type', 'User-Agent'])
            ->mapWithKeys(fn ($h) => [$h => $request->header($h)])->filter()->all();
        $id = DB::table('playground_webhooks')->insertGetId(['boite' => $boite, 'entetes' => json_encode($entetes), 'donnees' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'signature_ok' => $ok, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('playground_webhooks')->where('boite', $boite)->where('id', '<=', $id - 200)->delete();
        if (random_int(1, 50) === 1) {
            DB::table('playground_webhooks')->where('created_at', '<', now()->subDays(3))->delete();
        }

        return response()->json(['ok' => true]);
    }

    // ------------------------------------------------------------------ tester son serveur

    /** Un webhook de test, signé, envoyé à l'adresse du développeur (HTTPS publique seulement, sans redirection). */
    public function serveur(Request $request)
    {
        $d = $request->validate(['url' => 'required|string|max:500', 'sorte' => 'required|in:completed,failed']);
        $url = trim($d['url']);
        $p = parse_url($url);
        $hote = $p['host'] ?? '';
        $ip = filter_var($hote, FILTER_VALIDATE_IP) ? $hote : gethostbyname($hote);
        if (($p['scheme'] ?? '') !== 'https' || $hote === '' || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return response()->json(['ok' => false, 'message' => 'Donnez une adresse HTTPS publique (pas localhost ni une adresse privée). En local, utilisez un tunnel (ngrok, Cloudflare Tunnel…).'], 422);
        }
        [$app, $demo] = $this->application($request);
        $secret = $demo || ! $app ? self::SECRET_DEMO : (string) $app->secret_key;
        $ok = $d['sorte'] === 'completed';
        $data = [
            'response_code' => $ok ? '00' : '1001', 'response_text' => 'Transaction '.$d['sorte'], 'hash' => '',
            'reference' => 'pgtest'.Str::lower(Str::random(8)), 'token' => 'test_pg'.Str::lower(Str::random(8)), 'status' => $d['sorte'],
            'fail_reason' => $ok ? '' : 'Paiement failed', 'amount' => 25000, 'fee' => 0, 'net' => 25000, 'currency' => 'XOF', 'country' => 'TG',
            'method' => 't-money-togo', 'method_name' => 'Yas', 'mode' => 'test',
            'customer' => ['name' => 'Client Test', 'email' => 'client.test@example.com', 'phone' => '+22890000000'], 'custom_data' => [],
        ];
        $ts = time();
        $sig = Payments::sign($data, $ts, $secret);
        $data['timestamp'] = $ts;
        $data['signature'] = $sig;
        $t0 = microtime(true);
        try {
            $r = Http::timeout(15)->withOptions(['allow_redirects' => false])->withHeaders(['Tchin-Timestamp' => (string) $ts, 'Tchin-Signature' => 'v1='.$sig])
                ->asForm()->post($url, ['data' => $data]);
        } catch (\Throwable $ex) {
            return response()->json(['ok' => true, 'statut' => null, 'duree' => (int) round((microtime(true) - $t0) * 1000), 'extrait' => 'Pas de réponse : '.Str::limit($ex->getMessage(), 160), 'envoye' => $data]);
        }

        return response()->json(['ok' => true, 'statut' => $r->status(), 'duree' => (int) round((microtime(true) - $t0) * 1000),
            'extrait' => Str::limit((string) $r->body(), 500), 'envoye' => $data, 'cle' => $demo ? self::SECRET_DEMO : null]);
    }
}
