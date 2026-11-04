<?php

namespace App\Http\Controllers;

use App\Models\ApiApp;
use App\Models\PaymentLink;
use App\Models\ShopifyBoutique;
use App\Models\ShopifyCommande;
use App\Models\ShopifyDemande;
use App\Models\ShopifySession;
use App\Services\Shopify;
use App\Services\ShopifyPaiements;
use App\Services\Telegram;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Shopify (4 nov. 2026) : l'app « Tchin » (installation, webhooks signés), la page « Payer avec Tchin » des clients,
 * et la page Shopify du marchand (relier une boutique, choisir l'application, test ou réel). Voir App\Services\Shopify.
 */
class ShopifyController extends Controller
{
    // ------------------------------------------------------------------ l'app, ouverte depuis Shopify

    /** L'adresse de l'app : à l'installation (ou si le jeton manque), l'autorisation ; sinon, la page du marchand. */
    public function app(Request $request)
    {
        $domaine = Shopify::domaine($request->query('shop'));
        $app = $domaine ? Shopify::adresseSignee($request->query()) : null;
        if (! $app) {
            abort(403);
        }
        $sorte = $app['sorte'] ?? 'attente';
        $b = ShopifyBoutique::where('domaine', $domaine)->where('sorte', $sorte)->first();
        // Pas encore installée, sans jeton valable (ou d'avant les jetons qui expirent), désinstallée, ou installée par une
        // autre app (nouvelle app du marchand) : l'autorisation.
        if (! $b || ! $b->jeton_renouvellement || ! Shopify::jeton($b) || $b->desinstallee_le || ($b->client_id && $b->client_id !== $app['client_id'])) {
            $etat = Str::random(40);
            $request->session()->put('shopify_etat', ['etat' => $etat, 'domaine' => $domaine, 'client_id' => $app['client_id']]);

            return redirect()->away(Shopify::urlAutorisation($domaine, $etat, $app));
        }

        return $this->versLaPage($b);
    }

    /** Le retour de l'autorisation : le jeton d'accès de la boutique, gardé chiffré. */
    public function retour(Request $request)
    {
        $attendu = $request->session()->pull('shopify_etat');
        $domaine = Shopify::domaine($request->query('shop'));
        $app = $domaine ? Shopify::adresseSignee($request->query()) : null;
        if (! $app || ! is_array($attendu) || ! hash_equals((string) $attendu['etat'], (string) $request->query('state'))
            || $attendu['domaine'] !== $domaine || ($attendu['client_id'] ?? '') !== $app['client_id']) {
            abort(403);
        }
        $acces = Shopify::echangerCode($domaine, (string) $request->query('code'), $app);
        if (! $acces) {
            abort(502, 'Shopify n’a pas donné l’accès. Réessayez depuis votre administration Shopify.');
        }
        $b = ShopifyBoutique::firstOrNew(['domaine' => $domaine, 'sorte' => $app['sorte'] ?? 'attente']);
        // Réinstallée après une désinstallation : elle est reliée de nouveau (la boutique a pu changer de mains).
        $relier = $b->exists && $b->desinstallee_le ? ['user_id' => null, 'api_app_id' => null] : [];
        $b->forceFill(['client_id' => $app['client_id'], 'installee_le' => now(), 'desinstallee_le' => null] + $relier + $acces)->save();
        Shopify::lireBoutique($b);

        return $this->versLaPage($b);
    }

    private function versLaPage(ShopifyBoutique $b)
    {
        if ($b->user_id) {
            if ($b->sorte === 'paiements' && $b->prete()) {
                ShopifyPaiements::configurer($b);

                return redirect()->away(ShopifyPaiements::pageShopify($b));
            }

            return redirect()->route('shopify');
        }
        // Pas encore reliée à un compte : un jeton à usage unique (1 heure), puis la connexion à Tchin.
        $b->forceFill(['liaison' => Str::random(48), 'liaison_expire' => now()->addHour()])->save();

        return redirect()->route('shopify', ['relier' => $b->liaison]);
    }

    // ------------------------------------------------------------------ les webhooks de Shopify

    public function webhooks(Request $request)
    {
        $corps = $request->getContent();
        $domaine = Shopify::domaine($request->header('X-Shopify-Shop-Domain'));
        $app = Shopify::webhookSigne($corps, $request->header('X-Shopify-Hmac-Sha256'), $domaine);
        if (! $app) {
            return response('', 401);
        }
        $sujet = (string) $request->header('X-Shopify-Topic');
        $d = json_decode($corps, true) ?: [];
        $b = $domaine ? ShopifyBoutique::where('domaine', $domaine)->where('sorte', $app['sorte'] ?? 'attente')->first() : null;

        switch ($sujet) {
            case 'orders/create':
                // Le lien est préparé dès la commande (la page de confirmation le retrouve tout de suite).
                if ($b && $b->sorte === 'attente' && $b->prete() && isset($d['id']) && Shopify::avecTchin($b, ['paymentGatewayNames' => $d['payment_gateway_names'] ?? []])) {
                    $r = Shopify::preparer($b, (int) $d['id']);
                    if (is_string($r)) {
                        Log::info('Shopify : commande '.$d['id'].' de '.$domaine.' non préparée : '.$r);
                    }
                }
                break;
            case 'app/uninstalled':
                // Seulement si c'est l'app qui a installé la boutique (une ancienne app désinstallée ne coupe rien).
                if ($b && (! $b->client_id || $b->client_id === $app['client_id'])) {
                    $b->forceFill(['jeton_acces' => null, 'jeton_expire' => null, 'jeton_renouvellement' => null, 'renouvellement_expire' => null, 'desinstallee_le' => now()])->save();
                    // Plus de paiement possible pour ses commandes en attente : elles ne pourraient plus être marquées payées.
                    PaymentLink::whereIn('id', ShopifyCommande::where('shopify_boutique_id', $b->id)->where('statut', 'pending')->whereNotNull('payment_link_id')->pluck('payment_link_id'))
                        ->update(['active' => false]);
                }
                break;
            case 'customers/redact':
                // Rien sur les clients n'est gardé ; les lignes de leurs commandes partent quand même.
                if ($b) {
                    ShopifyCommande::where('shopify_boutique_id', $b->id)->whereIn('commande_id', array_map('intval', (array) ($d['orders_to_redact'] ?? [])))->delete();
                    // L'app officielle garde l'e-mail du client (pour un remboursement) : effacé.
                    ShopifySession::where('shopify_boutique_id', $b->id)->whereNotNull('email')->where('created_at', '<', now()->subDays(1))
                        ->update(['email' => null]);
                }
                break;
            case 'shop/redact':
                // 48 h après la désinstallation : effacée, sauf si la boutique a réinstallé l'app entre-temps.
                if ($b && $b->desinstallee_le) {
                    $b->delete();
                }
                break;
            case 'customers/data_request':
            default:
                break;
        }

        return response('', 200);
    }

    // ------------------------------------------------------------------ le client

    private static function idCommande(?string $v): int
    {
        return (int) (preg_match('#(\d{1,20})$#', (string) $v, $m) ? $m[1] : 0);
    }

    /** « Payer avec Tchin » (le bloc de la page de confirmation) : le lien de paiement de la commande, puis retour à la commande. */
    public function payer(Request $request)
    {
        $domaine = Shopify::domaine($request->query('shop'));
        $id = self::idCommande($request->query('commande'));
        $b = ShopifyBoutique::attente($domaine);
        if (! $b || ! $id) {
            return response()->view('shopify.message', ['message' => 'Commande introuvable.'], 404);
        }
        $r = Shopify::preparer($b, $id);
        if (is_string($r)) {
            return response()->view('shopify.message', ['message' => $r, 'boutique' => $b], 422);
        }
        if (in_array($r->statut, ['marquee', 'test'], true)) {
            return redirect()->route('shopify.merci', ['shop' => $b->domaine, 'commande' => $id]);
        }

        return redirect()->away($r->paymentLink->url());
    }

    /** Après le paiement : le client revient ici (la page de la commande chez Shopify est un champ protégé). */
    public function merci(Request $request)
    {
        $domaine = Shopify::domaine($request->query('shop'));
        $b = ShopifyBoutique::attente($domaine);

        return response()->view('shopify.message', [
            'titre'    => 'Merci, votre paiement est envoyé.',
            'message'  => 'Votre commande est confirmée dès que Tchin reçoit le paiement : la page de la boutique se met à jour toute seule. Vous pouvez fermer cet onglet.',
            'boutique' => $b,
        ]);
    }

    /** L'état d'une commande, pour le bloc de la page de confirmation (lu par Shopify : ouvert à tous, sans données). */
    public function etat(Request $request)
    {
        $domaine = Shopify::domaine($request->query('shop'));
        $id = self::idCommande($request->query('commande'));
        $reponse = ['tchin' => false, 'statut' => 'inconnue'];
        $b = $id ? ShopifyBoutique::attente($domaine) : null;
        if ($b && $b->prete()) {
            $c = ShopifyCommande::where('shopify_boutique_id', $b->id)->where('commande_id', $id)->first();
            if ($c) {
                if ($c->statut === 'pending' && $c->updated_at->lt(now()->subSeconds(5))) {
                    Shopify::synchroniser($c, 'page');
                    $c->refresh();
                }
                $reponse = in_array($c->statut, ['cancelled', 'reglee'], true) ? ['tchin' => false, 'statut' => 'non']
                    : ['tchin' => true, 'statut' => in_array($c->statut, ['marquee', 'test'], true) ? 'payee' : 'a_payer'];
            } else {
                // Pas encore vue (le webhook arrive après la page) : la commande est lue chez Shopify, au plus une fois par minute.
                $avec = Cache::remember('shopify-avec-'.$b->id.'-'.$id, 60, function () use ($b, $id) {
                    $o = Shopify::lireCommande($b, $id);

                    return $o && Shopify::avecTchin($b, $o) && ! $o['cancelledAt'] && in_array($o['displayFinancialStatus'], ['PENDING', 'PARTIALLY_PAID'], true);
                });
                $reponse = ['tchin' => $avec, 'statut' => $avec ? 'a_payer' : 'non'];
            }
        }

        return response()->json($reponse)->header('Access-Control-Allow-Origin', '*')->header('Cache-Control', 'no-store');
    }

    /** Le webhook de Tchin pour ces paiements : rien n'est cru, le paiement est relu dans la base. */
    public function tchin(Request $request)
    {
        // Tchin envoie ses webhooks sous « data » (formulaire : data[reference]=…) ; « reference » seul est aussi lu.
        $token = (string) ($request->input('data.reference') ?? $request->input('reference'));
        $lien = preg_match('/^[a-z0-9]{8,32}$/', $token) ? PaymentLink::where('token', $token)->first() : null;
        $c = $lien ? ShopifyCommande::where('payment_link_id', $lien->id)->first() : null;
        if ($c) {
            Shopify::synchroniser($c, 'webhook');
        } elseif ($lien && ($s = ShopifySession::where('sorte', 'paiement')->where('payment_link_id', $lien->id)->first())) {
            ShopifyPaiements::suivre($s, 'webhook');
        }

        return response()->json(['ok' => true]);
    }

    // ------------------------------------------------------------------ le marchand (connecté à Tchin)

    /** L'ancienne page Shopify : tout est dans la page API, onglet Shopify (et la feuille « relier »). */
    public function page(Request $request)
    {
        $jeton = (string) $request->query('relier', '');

        return redirect()->route('api', $jeton !== '' ? ['onglet' => 'shopify', 'relier' => $jeton] : ['onglet' => 'shopify']);
    }

    /** Une réponse aux feuilles de la page API : JSON (ok, message, et où aller si besoin). */
    private static function json(bool $ok, string $message, int $code = 200, array $plus = [])
    {
        return response()->json(['ok' => $ok, 'message' => $message] + $plus, $code);
    }

    public function relier(Request $request)
    {
        $data = $request->validate(['jeton' => 'required|string|size:48', 'app' => 'required|integer']);
        $u = $request->user();
        $app = ApiApp::where('id', $data['app'])->where('user_id', $u->id)->first();
        $b = ShopifyBoutique::where('liaison', $data['jeton'])->where('liaison_expire', '>', now())->whereNull('user_id')->first();
        if (! $app || ! $b) {
            return self::json(false, 'Ce lien a expiré : rouvrez l’app Tchin depuis votre administration Shopify.', 422);
        }
        $b->forceFill(['user_id' => $u->id, 'api_app_id' => $app->id, 'liaison' => null, 'liaison_expire' => null])->save();
        if ($b->sorte === 'paiements') {
            if (! ShopifyPaiements::configurer($b->refresh())) {
                return self::json(false, 'Boutique reliée, mais Shopify n’a pas encore accepté l’activation : rouvrez l’app Tchin depuis Shopify.', 422);
            }

            return self::json(true, 'Boutique reliée : activez Tchin dans vos réglages de paiement Shopify.', 200, ['aller' => ShopifyPaiements::pageShopify($b)]);
        }

        return self::json(true, 'La boutique '.($b->nom ?: $b->domaine).' est reliée à votre compte.');
    }

    public function reglages(Request $request, ShopifyBoutique $boutique)
    {
        abort_unless((int) $boutique->user_id === (int) $request->user()->id, 404);
        $data = $request->validate([
            'app'       => 'required|integer',
            'mode'      => 'required|in:test,live',
            'nom_moyen' => 'required|string|min:2|max:80',
            'relance'   => 'required|boolean',
            'annuler'   => 'required|in:0,24,48,72,168',
        ]);
        $app = ApiApp::where('id', $data['app'])->where('user_id', $request->user()->id)->first();
        if (! $app) {
            return self::json(false, 'Application introuvable.', 422);
        }
        $boutique->forceFill(['api_app_id' => $app->id, 'mode' => $data['mode'], 'nom_moyen' => trim(strip_tags($data['nom_moyen'])),
            'relance' => (bool) $data['relance'], 'annuler_apres' => (int) $data['annuler']])->save();

        return self::json(true, 'Réglages enregistrés.');
    }

    public function retirer(Request $request, ShopifyBoutique $boutique)
    {
        abort_unless((int) $boutique->user_id === (int) $request->user()->id, 404);
        $boutique->forceFill(['user_id' => null, 'api_app_id' => null])->save();

        return self::json(true, 'La boutique n’est plus reliée à votre compte. Désinstallez aussi l’app Tchin dans Shopify.');
    }

    /** Une demande : changer l'application qui recevra l'argent. */
    public function demandeModifier(Request $request, ShopifyDemande $demande)
    {
        abort_unless((int) $demande->user_id === (int) $request->user()->id, 404);
        $app = ApiApp::where('id', (int) $request->input('app'))->where('user_id', $request->user()->id)->first();
        if (! $app) {
            return self::json(false, 'Choisissez une de vos applications.', 422);
        }
        $demande->forceFill(['api_app_id' => $app->id])->save();

        return self::json(true, 'Demande modifiée : l’argent arrivera sur « '.$app->name.' ».');
    }

    /** Une demande : annulée (ou refusée : supprimée), elle disparaît. */
    public function demandeAnnuler(Request $request, ShopifyDemande $demande)
    {
        abort_unless((int) $demande->user_id === (int) $request->user()->id, 404);
        $demande->delete();

        return self::json(true, 'La demande pour '.$demande->domaine.' est annulée.');
    }

    /** La boutique existe-t-elle chez Shopify ? (« Store unavailable » = non ; sans réponse, on ne bloque pas.) */
    private static function boutiqueExiste(string $domaine): bool
    {
        try {
            $r = \Illuminate\Support\Facades\Http::timeout(8)->withoutRedirecting()->get('https://'.$domaine.'/');
        } catch (\Throwable) {
            return true;
        }

        return ! ($r->status() === 404 && str_contains(Str::lower($r->body()), 'unavailable'));
    }

    /**
     * Un marchand demande l'app Tchin de sa boutique (Shopify n'en autorise qu'une boutique par app) : Wintg est
     * prévenu, prépare l'app, et le lien d'installation arrive par e-mail et sur cette page (shopify:demandes).
     */
    public function demande(Request $request)
    {
        $repondre = fn (bool $ok, string $message, int $code = 200) => response()->json(['ok' => $ok, 'message' => $message], $code);
        $u = $request->user();
        if (($u->kyc_status ?? 'none') !== 'approved') {
            return $repondre(false, 'Votre compte doit être vérifié pour brancher une boutique.', 403);
        }
        $domaine = Shopify::domaine($request->input('domaine'));
        if (! $domaine) {
            return $repondre(false, 'Indiquez l’adresse en .myshopify.com de votre boutique (Shopify › Réglages › Domaines).', 422);
        }
        $app = ApiApp::where('id', (int) $request->input('app'))->where('user_id', $u->id)->first();
        if (! $app) {
            return $repondre(false, 'Choisissez l’application Tchin qui recevra les paiements.', 422);
        }
        if (! self::boutiqueExiste($domaine)) {
            return $repondre(false, 'Cette boutique n’existe pas chez Shopify : vérifiez l’adresse dans Shopify › Réglages › Domaines.', 422);
        }
        if (ShopifyBoutique::where('domaine', $domaine)->where('user_id', $u->id)->exists()) {
            return $repondre(false, 'Cette boutique est déjà reliée à votre compte.', 422);
        }
        if (ShopifyDemande::where('user_id', $u->id)->where('statut', 'nouvelle')->where('domaine', '!=', $domaine)->count() >= 3) {
            return $repondre(false, 'Vous avez déjà 3 demandes en cours : Wintg vous répond au plus vite.', 422);
        }
        $d = ShopifyDemande::firstOrNew(['user_id' => $u->id, 'domaine' => $domaine]);
        if ($d->exists && $d->statut === 'prete') {
            $d->forceFill(['api_app_id' => $app->id])->save();

            return $repondre(true, 'L’app de cette boutique est déjà prête : installez-la depuis la liste.');
        }
        $d->forceFill(['statut' => 'nouvelle', 'note' => null, 'api_app_id' => $app->id])->save();
        (new Telegram)->message('🛍 <b>Shopify</b> : demande d’app #'.$d->id.' pour '.e($domaine).' ('.e($u->email).'). php artisan shopify:demandes');
        Log::info('Shopify : demande d’app #'.$d->id.' pour '.$domaine.' (compte #'.$u->id.').');

        return $repondre(true, 'Demande envoyée : Wintg prépare l’app de votre boutique et vous envoie son lien par e-mail.');
    }

    // ------------------------------------------------------------------ l'app officielle (Payments Partner)

    /** La boutique de l'app officielle qui appelle (en-tête Shopify-Shop-Domain), si l'appel vient bien de Shopify. */
    private function boutiquePaiements(Request $request): ?ShopifyBoutique
    {
        if (! ShopifyPaiements::app() || ! ShopifyPaiements::mtls($request)) {
            return null;
        }
        $domaine = Shopify::domaine($request->header('Shopify-Shop-Domain'));

        return $domaine ? ShopifyBoutique::where('domaine', $domaine)->where('sorte', 'paiements')->whereNull('desinstallee_le')->first() : null;
    }

    /** Shopify ouvre une session de paiement : l'adresse de la page de paiement Tchin. */
    public function paiementSession(Request $request)
    {
        $b = $this->boutiquePaiements($request);
        if (! $b) {
            return response()->json(['error' => 'Refusé.'], 401);
        }
        [$code, $corps] = ShopifyPaiements::session($b, (array) $request->json()->all());

        return response()->json((object) $corps, $code);
    }

    /** Shopify ouvre une session de remboursement : 201, puis le lien de retrait du client. */
    public function remboursementSession(Request $request)
    {
        $b = $this->boutiquePaiements($request);
        if (! $b) {
            return response()->json(['error' => 'Refusé.'], 401);
        }
        [$code, $corps] = ShopifyPaiements::remboursement($b, (array) $request->json()->all());

        return $code === 201 ? response('', 201) : response()->json((object) $corps, $code);
    }

    /**
     * Le client revient de la page de paiement Tchin : payé → la page de Shopify ; Mobile Money à valider → on attend
     * un peu (la page se recharge), puis Shopify met la commande en attente ; rien payé → réessayer ou revenir à la caisse.
     */
    public function paiementRetour(Request $request, string $jeton)
    {
        $s = ShopifySession::where('sorte', 'paiement')->where('jeton', $jeton)->first();
        if (! $s) {
            return response()->view('shopify.message', ['message' => 'Paiement introuvable.'], 404);
        }
        $tx = \App\Models\Transaction::where('payment_link_id', $s->payment_link_id)->latest('id')->first();
        // Mobile Money à valider depuis plus d'une minute et demie : la commande passe « en attente » chez Shopify.
        $attendre = $tx && $tx->status === 'pending' && $tx->created_at->lt(now()->subSeconds(90));
        ShopifyPaiements::suivre($s, 'retour', $attendre);
        $s->refresh();
        if ($s->suite_url && in_array($s->statut, ['resolue', 'en_attente', 'rejetee'], true)) {
            return redirect()->away($s->suite_url);
        }
        if ($tx && $tx->status === 'pending') {
            return response()->view('shopify.message', [
                'titre'    => 'Validez le paiement sur votre téléphone',
                'message'  => 'Tchin attend la confirmation de votre opérateur. Cette page se met à jour toute seule.',
                'boutique' => $s->boutique,
                'recharger' => 5,
            ]);
        }

        return response()->view('shopify.message', [
            'titre'    => 'Le paiement n’est pas terminé',
            'message'  => 'Vous pouvez réessayer, ou revenir à la caisse pour choisir un autre moyen de paiement.',
            'boutique' => $s->boutique,
            'actions'  => [['Réessayer', $s->paymentLink?->url()], ['Revenir à la caisse', $s->annuler_url]],
        ]);
    }
}
