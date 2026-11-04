<?php

namespace App\Services;

use App\Mail\ShopifyRappel;
use App\Models\PaymentLink;
use App\Models\ShopifyApp;
use App\Models\ShopifyBoutique;
use App\Models\ShopifyCommande;
use App\Models\Transaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Shopify (4 nov. 2026), en attendant que Shopify accepte Tchin comme moyen de paiement de sa caisse (partenaire de
 * paiement) : la boutique ajoute un moyen de paiement MANUEL nommé « Tchin » ; après la commande, la page de
 * confirmation (bloc de l'app « Tchin ») propose « Payer avec Tchin » ; le client paie sur la page de paiement Tchin
 * (lien de paiement de l'application du marchand : mêmes frais, mêmes moyens) puis revient sur sa commande ; quand
 * Tchin confirme, la commande est marquée payée chez Shopify (orderMarkAsPaid).
 *
 * Rien n'est cru sur parole : la commande est relue chez Shopify (moyen, montant dû, devise) avant de créer le lien,
 * et l'état du paiement est relu dans la base de Tchin avant de marquer la commande payée.
 */
class Shopify
{
    public const VERSION = '2026-10';
    public const PORTEES = 'read_orders,write_orders';

    /**
     * Les apps qui peuvent servir une boutique (4 nov. 2026) : d'abord celles qui lui sont réservées (une app
     * « personnalisée » par marchand), puis celles pour toutes (l'app publique « Tchin » de .env, et celles de la
     * table sans boutique). Chacune : ['client_id' => ..., 'secret' => ...].
     */
    public static function apps(?string $domaine): array
    {
        $apps = [];
        $q = ShopifyApp::query()->where(fn ($w) => $w->whereNull('domaine')->when($domaine, fn ($x) => $x->orWhere('domaine', $domaine)));
        foreach ($q->orderByRaw('domaine is null')->orderBy('id')->get() as $a) {
            $apps[$a->client_id] = ['client_id' => $a->client_id, 'secret' => (string) $a->client_secret, 'sorte' => 'attente'];
        }
        $id = (string) config('services.shopify.client_id');
        $secret = (string) config('services.shopify.client_secret');
        if ($id !== '' && $secret !== '' && ! isset($apps[$id])) {
            $apps[$id] = ['client_id' => $id, 'secret' => $secret, 'sorte' => 'attente'];
        }
        // L'app officielle de la caisse (Payments Partner), quand Shopify l'aura acceptée.
        if (($p = ShopifyPaiements::app()) && ! isset($apps[$p['client_id']])) {
            $apps[$p['client_id']] = $p;
        }

        return array_values($apps);
    }

    /** Au moins une app est déclarée (clés de l'app publique dans .env, ou apps personnalisées en base). */
    public static function prete(): bool
    {
        return (string) config('services.shopify.client_id') !== '' || ShopifyApp::exists();
    }

    /** Un domaine de boutique valable (boutique.myshopify.com), en minuscules, ou null. */
    public static function domaine(?string $d): ?string
    {
        $d = Str::lower(trim((string) $d));
        $d = preg_replace('#^https?://#', '', $d);
        $d = rtrim((string) $d, '/');

        return preg_match('/^[a-z0-9][a-z0-9-]{0,60}\.myshopify\.com$/', $d) ? $d : null;
    }

    // ------------------------------------------------------------------ l'installation (OAuth)

    public static function urlAutorisation(string $domaine, string $etat, array $app): string
    {
        return 'https://'.$domaine.'/admin/oauth/authorize?'.http_build_query([
            'client_id'    => $app['client_id'],
            'scope'        => ($app['sorte'] ?? 'attente') === 'paiements' ? ShopifyPaiements::PORTEES : self::PORTEES,
            'redirect_uri' => route('shopify.retour'),
            'state'        => $etat,
        ]);
    }

    /**
     * La signature d'une adresse envoyée par Shopify (installation, ouverture de l'app) : HMAC-SHA256 hex des
     * paramètres triés, avec la clé secrète de l'une des apps de la boutique. Rend cette app, ou null.
     */
    public static function adresseSignee(array $requete): ?array
    {
        $hmac = Str::lower((string) ($requete['hmac'] ?? ''));
        $ts = (int) ($requete['timestamp'] ?? 0);
        if ($hmac === '' || abs(time() - $ts) >= 86400) {
            return null;
        }
        unset($requete['hmac'], $requete['signature']);
        ksort($requete);
        $morceaux = [];
        foreach ($requete as $k => $v) {
            $morceaux[] = $k.'='.(is_array($v) ? '["'.implode('", "', $v).'"]' : $v);
        }
        $message = implode('&', $morceaux);
        foreach (self::apps(self::domaine($requete['shop'] ?? null)) as $a) {
            if (hash_equals(hash_hmac('sha256', $message, $a['secret']), $hmac)) {
                return $a;
            }
        }

        return null;
    }

    /** La signature d'un webhook de Shopify : HMAC-SHA256 en base64 du corps brut. Rend l'app qui l'a signé, ou null. */
    public static function webhookSigne(string $corps, ?string $entete, ?string $domaine): ?array
    {
        if (! $entete) {
            return null;
        }
        foreach (self::apps($domaine) as $a) {
            if (hash_equals(base64_encode(hash_hmac('sha256', $corps, $a['secret'], true)), $entete)) {
                return $a;
            }
        }

        return null;
    }

    /**
     * Échange le code de l'installation contre un jeton d'accès hors ligne QUI EXPIRE (Shopify n'accepte plus les
     * autres depuis déc. 2025) : 1 heure, avec un jeton de renouvellement de 90 jours.
     */
    public static function echangerCode(string $domaine, string $code, array $app): ?array
    {
        $r = Http::timeout(15)->asJson()->post('https://'.$domaine.'/admin/oauth/access_token', [
            'client_id'     => $app['client_id'],
            'client_secret' => $app['secret'],
            'code'          => $code,
            'expiring'      => 1,
        ]);
        if (! $r->successful() || ! is_string($r->json('access_token'))) {
            Log::warning('Shopify : échange du code refusé pour '.$domaine.' ('.$r->status().')');

            return null;
        }

        return self::champsJeton((array) $r->json()) + ['portees' => (string) $r->json('scope')];
    }

    /** Les colonnes de la boutique tirées d'une réponse de jeton de Shopify. */
    private static function champsJeton(array $j): array
    {
        return [
            'jeton_acces'           => (string) $j['access_token'],
            'jeton_expire'          => isset($j['expires_in']) ? now()->addSeconds((int) $j['expires_in']) : null,
            'jeton_renouvellement'  => isset($j['refresh_token']) ? (string) $j['refresh_token'] : null,
            'renouvellement_expire' => isset($j['refresh_token_expires_in']) ? now()->addSeconds((int) $j['refresh_token_expires_in']) : null,
        ];
    }

    /**
     * Le jeton d'accès valable de la boutique : renouvelé s'il expire dans moins de 5 minutes (ou si $forcer), un seul
     * renouvellement à la fois (chacun retire le précédent). Le renouvellement refusé : le marchand rouvrira l'app.
     */
    public static function jeton(ShopifyBoutique $b, bool $forcer = false): ?string
    {
        if (! $b->jeton_acces) {
            return null;
        }
        if (! $forcer && (! $b->jeton_expire || $b->jeton_expire->gt(now()->addMinutes(5)))) {
            return $b->jeton_acces;
        }
        if (! $b->jeton_renouvellement) {
            return $b->jeton_expire && $b->jeton_expire->isFuture() ? $b->jeton_acces : null;
        }
        $verrou = Cache::lock('shopify-jeton-'.$b->id, 20);
        if (! $verrou->block(15)) {
            $b->refresh();

            return $b->jeton_acces;
        }
        try {
            $b->refresh();
            if (! $forcer && $b->jeton_expire && $b->jeton_expire->gt(now()->addMinutes(5))) {
                return $b->jeton_acces; // renouvelé entre-temps par un autre appel
            }
            $app = self::app($b->client_id, $b->domaine);
            if (! $app) {
                return null;
            }
            $r = Http::timeout(15)->asForm()->post('https://'.$b->domaine.'/admin/oauth/access_token', [
                'client_id'     => $app['client_id'],
                'client_secret' => $app['secret'],
                'grant_type'    => 'refresh_token',
                'refresh_token' => $b->jeton_renouvellement,
            ]);
            if (! $r->successful() || ! is_string($r->json('access_token'))) {
                Log::warning('Shopify : renouvellement du jeton refusé pour '.$b->domaine.' ('.$r->status().')');
                if (in_array($r->status(), [400, 401, 403], true)) {
                    $b->forceFill(['jeton_acces' => null, 'jeton_expire' => null, 'jeton_renouvellement' => null, 'renouvellement_expire' => null])->save();
                }

                return null;
            }
            $b->forceFill(self::champsJeton((array) $r->json()))->save();

            return $b->jeton_acces;
        } finally {
            $verrou->release();
        }
    }

    /** L'app d'un client_id (celle qui a installé une boutique). */
    public static function app(?string $clientId, ?string $domaine): ?array
    {
        foreach (self::apps($domaine) as $a) {
            if ($clientId && hash_equals($a['client_id'], (string) $clientId)) {
                return $a;
            }
        }

        return null;
    }

    // ------------------------------------------------------------------ l'API de Shopify

    /** Un appel GraphQL à l'API Admin de la boutique (ou « payments_apps »). Rend ['data' => …] ou ['erreur' => '…']. */
    public static function graphql(ShopifyBoutique $b, string $requete, array $variables = [], string $api = 'admin'): array
    {
        $jeton = self::jeton($b);
        if (! $jeton) {
            return ['erreur' => 'Boutique non installée (ou accès à renouveler : rouvrez l’app Tchin dans Shopify).'];
        }
        $r = Http::timeout(20)->withHeaders(['X-Shopify-Access-Token' => $jeton])->asJson()
            ->post('https://'.$b->domaine.'/'.($api === 'payments_apps' ? 'payments_apps' : 'admin').'/api/'.self::VERSION.'/graphql.json', ['query' => $requete, 'variables' => (object) $variables]);
        if ($r->status() === 401) {
            return ['erreur' => 'Accès refusé par Shopify (app désinstallée ?).'];
        }
        if (! $r->successful() || $r->json('errors')) {
            return ['erreur' => 'Shopify a répondu '.$r->status().'.'];
        }

        return ['data' => (array) $r->json('data')];
    }

    /** Le nom, la devise et le type de la boutique, gardés à l'installation. */
    public static function lireBoutique(ShopifyBoutique $b): void
    {
        $r = self::graphql($b, '{ shop { name currencyCode plan { partnerDevelopment } } }');
        if (isset($r['data']['shop'])) {
            $s = $r['data']['shop'];
            $b->forceFill([
                'nom'           => Str::limit((string) $s['name'], 155, ''),
                'devise'        => (string) $s['currencyCode'],
                'developpement' => (bool) ($s['plan']['partnerDevelopment'] ?? false),
            ])->save();
        }
    }

    /** La commande, lue chez Shopify (son moyen de paiement, ce qui reste à payer, sa page). */
    public static function lireCommande(ShopifyBoutique $b, int $id): ?array
    {
        $r = self::graphql($b, 'query($id: ID!) { order(id: $id) { legacyResourceId name test cancelledAt displayFinancialStatus paymentGatewayNames totalOutstandingSet { shopMoney { amount currencyCode } } } }', ['id' => 'gid://shopify/Order/'.$id]);

        return $r['data']['order'] ?? null;
    }

    /** La commande a été passée avec le moyen « Tchin » de la boutique (le nom choisi dans Shopify). */
    public static function avecTchin(ShopifyBoutique $b, array $commande): bool
    {
        $nom = Str::lower(trim($b->nom_moyen ?: 'Tchin'));
        foreach ((array) ($commande['paymentGatewayNames'] ?? []) as $g) {
            if (Str::lower(trim((string) $g)) === $nom) {
                return true;
            }
        }

        return false;
    }

    // ------------------------------------------------------------------ le paiement d'une commande

    /**
     * Prépare (ou reprend) le paiement Tchin d'une commande : relue chez Shopify, elle doit être passée avec « Tchin »,
     * en F CFA, non annulée et encore à payer. Rend la ligne, ou un message pour le client.
     */
    public static function preparer(ShopifyBoutique $b, int $id): ShopifyCommande|string
    {
        if (! $b->prete()) {
            return 'Le paiement avec Tchin n’est pas encore ouvert dans cette boutique.';
        }
        $o = self::lireCommande($b, $id);
        if (! $o) {
            return 'Commande introuvable.';
        }
        $existante = ShopifyCommande::where('shopify_boutique_id', $b->id)->where('commande_id', $id)->first();
        if ($existante && in_array($existante->statut, ['marquee', 'test'], true)) {
            return $existante;
        }
        if (! self::avecTchin($b, $o)) {
            return 'Cette commande n’a pas été passée avec Tchin.';
        }
        if ($o['cancelledAt']) {
            return 'Cette commande a été annulée.';
        }
        if (! in_array($o['displayFinancialStatus'], ['PENDING', 'PARTIALLY_PAID'], true)) {
            return 'Cette commande est déjà réglée.';
        }
        $du = $o['totalOutstandingSet']['shopMoney'] ?? [];
        if (($du['currencyCode'] ?? '') !== 'XOF') {
            return 'Tchin encaisse en franc CFA : cette boutique doit être en XOF.';
        }
        $montant = (int) round((float) ($du['amount'] ?? 0));
        if ($montant < 100 || $montant > 100000000) {
            return 'Avec Tchin, un paiement va de 100 F à 100 000 000 F.';
        }

        $app = $b->apiApp;
        $env = $b->mode === 'live' ? 'live' : 'sandbox';
        $lien = $existante?->paymentLink;
        // Le lien d'avant reste bon s'il est du même montant, du même mode et pas encore payé.
        if ($lien && ((int) $lien->amount !== $montant || $lien->env !== $env || ! $lien->active)) {
            $lien = null;
        }
        if (! $lien) {
            do {
                $token = Str::lower(Str::random(14));
            } while (PaymentLink::where('token', $token)->exists());
            $titre = 'Commande '.$o['name'];
            $lien = $app->user->paymentLinks()->create([
                'api_app_id'       => $app->id,
                'token'            => $token,
                'title'            => $titre,
                'description'      => Str::limit($titre.' · '.($b->nom ?: $b->domaine), 250, ''),
                'amount'           => $montant,
                'is_fixed'         => true,
                'fees_on_customer' => (bool) $app->fees_on_customer,
                'env'              => $env,
                'active'           => true,
                // La page de la commande (statusPageUrl) est un champ protégé chez Shopify : retour sur une page Tchin.
                'return_url'       => route('shopify.merci', ['shop' => $b->domaine, 'commande' => $id]),
                'cancel_url'       => 'https://'.$b->domaine,
                'callback_url'     => route('shopify.tchin'),
                'payment_methods'  => $app->moyensPaiement(),
                'kind'             => 'shopify', // ses paiements se voient « Shopify » dans les transactions
            ]);
        }

        return ShopifyCommande::updateOrCreate(
            ['shopify_boutique_id' => $b->id, 'commande_id' => $id],
            ['nom' => Str::limit((string) $o['name'], 38, ''), 'montant' => $montant, 'payment_link_id' => $lien->id, 'statut' => 'pending',
                'mode' => $b->mode === 'live' ? 'live' : 'test', 'erreur' => null]
        );
    }

    /**
     * Relit le paiement dans la base de Tchin ; payé : la commande est marquée payée chez Shopify, une seule fois.
     * En mode test, seule une commande d'essai (ou d'une boutique de développement) est marquée payée : une vraie
     * commande reçoit seulement l'étiquette « Tchin test (non payée) ».
     */
    public static function synchroniser(ShopifyCommande $c, string $source): string
    {
        $verrou = Cache::lock('shopify-commande-'.$c->id, 30);
        if (! $verrou->get()) {
            return 'déjà en cours';
        }
        try {
            $c->refresh();
            if (in_array($c->statut, ['marquee', 'test'], true)) {
                return 'déjà fait';
            }
            $lien = $c->paymentLink;
            $tx = $lien ? Transaction::where('payment_link_id', $lien->id)->latest('id')->first() : null;
            if (! $tx || $tx->status !== 'completed') {
                return 'en attente';
            }
            if ((int) $lien->amount !== (int) $c->montant || ($lien->env === 'live') !== ($c->mode === 'live')) {
                $c->forceFill(['erreur' => 'Montant ou mode différent : à vérifier.'])->save();
                Log::warning('Shopify : commande '.$c->id.' payée mais montant ou mode différent.');

                return 'à vérifier';
            }
            $b = $c->boutique;
            $c->forceFill(['payee_le' => $c->payee_le ?: now()])->save();

            $o = self::lireCommande($b, (int) $c->commande_id);
            if (! $o) {
                $c->forceFill(['erreur' => 'Commande illisible chez Shopify.'])->save();

                return 'commande illisible';
            }
            $gid = 'gid://shopify/Order/'.$c->commande_id;
            if ($o['cancelledAt']) {
                // Payée alors que la commande était annulée (l'argent est sur le solde du marchand) : à lui de voir.
                $c->forceFill(['erreur' => 'Payée après l’annulation : rouvrez la commande ou remboursez le client.'])->save();
                self::graphql($b, 'mutation($id: ID!, $tags: [String!]!) { tagsAdd(id: $id, tags: $tags) { userErrors { message } } }', ['id' => $gid, 'tags' => ['Tchin payée après annulation']]);
                Log::warning('Shopify : commande '.$c->nom.' de '.$b->domaine.' payée après son annulation.');

                return 'payée après annulation';
            }
            $essai = (bool) $o['test'] || $b->developpement;
            if ($c->mode !== 'live' && ! $essai) {
                self::graphql($b, 'mutation($id: ID!, $tags: [String!]!) { tagsAdd(id: $id, tags: $tags) { userErrors { message } } }', ['id' => $gid, 'tags' => ['Tchin test (non payée)']]);
                $c->forceFill(['statut' => 'test', 'erreur' => null])->save();

                return 'payée en test (non marquée)';
            }
            if (in_array($o['displayFinancialStatus'], ['PENDING', 'PARTIALLY_PAID'], true)) {
                $r = self::graphql($b, 'mutation($input: OrderMarkAsPaidInput!) { orderMarkAsPaid(input: $input) { order { displayFinancialStatus } userErrors { message } } }', ['input' => ['id' => $gid]]);
                $erreurs = $r['data']['orderMarkAsPaid']['userErrors'] ?? [];
                if (isset($r['erreur']) || $erreurs) {
                    $c->forceFill(['erreur' => Str::limit($r['erreur'] ?? (string) ($erreurs[0]['message'] ?? 'refus'), 250, '')])->save();

                    return 'marquage refusé';
                }
            }
            self::graphql($b, 'mutation($id: ID!, $tags: [String!]!) { tagsAdd(id: $id, tags: $tags) { userErrors { message } } }', ['id' => $gid, 'tags' => [$c->mode === 'live' ? 'Tchin' : 'Tchin test']]);
            $c->forceFill(['statut' => 'marquee', 'marquee_le' => now(), 'erreur' => null])->save();
            Log::info('Shopify : commande '.$c->nom.' de '.$b->domaine.' payée ('.$source.').');

            return 'payée';
        } finally {
            $verrou->release();
        }
    }

    // ------------------------------------------------------------------ le suivi : relances et annulation

    /**
     * L'e-mail du client (champ protégé « Email » de Shopify, accordé à l'app) : lu au moment d'écrire, jamais gardé.
     * Sans l'accord de Shopify, la requête est refusée : null.
     */
    public static function emailCommande(ShopifyBoutique $b, int $id): ?string
    {
        $r = self::graphql($b, 'query($id: ID!) { order(id: $id) { email } }', ['id' => 'gid://shopify/Order/'.$id]);
        $e = trim((string) ($r['data']['order']['email'] ?? ''));

        return filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : null;
    }

    /**
     * La commande n'est plus à payer chez Shopify (annulée, ou réglée autrement) : la ligne est close et le lien de
     * paiement fermé. Rend true si c'est le cas.
     */
    public static function closeChezShopify(ShopifyCommande $c, array $o): bool
    {
        if ($o['cancelledAt']) {
            $statut = 'cancelled';
        } elseif (! in_array($o['displayFinancialStatus'], ['PENDING', 'PARTIALLY_PAID'], true)) {
            $statut = 'reglee';
        } else {
            return false;
        }
        $c->paymentLink?->forceFill(['active' => false])->save();
        $c->forceFill(['statut' => $statut, 'annulee_le' => $statut === 'cancelled' ? ($c->annulee_le ?: now()) : $c->annulee_le])->save();

        return true;
    }

    /** L'heure où une commande jamais payée sera annulée (null : jamais). */
    public static function limite(ShopifyCommande $c): ?\Illuminate\Support\Carbon
    {
        $h = (int) ($c->boutique?->annuler_apres ?? 0);

        return $h > 0 ? $c->created_at->copy()->addHours($h) : null;
    }

    /**
     * Relance le client d'une commande pas encore payée : le lien « Payer avec Tchin » par e-mail. La relance compte
     * même sans e-mail lisible (pas de boucle).
     */
    public static function relancer(ShopifyCommande $c): string
    {
        $b = $c->boutique;
        if (! $b || ! $b->prete() || ! $b->relance) {
            return 'relances coupées';
        }
        // L'annulation tombe dans l'heure (ou est passée) : pas de rappel, la commande va être annulée.
        if (($limite = self::limite($c)) && $limite->lt(now()->addHour())) {
            return 'trop tard';
        }
        if (self::synchroniser($c, 'relance') === 'payée' || $c->refresh()->statut !== 'pending') {
            return 'déjà payée';
        }
        $o = self::lireCommande($b, (int) $c->commande_id);
        if (! $o) {
            return 'commande illisible';
        }
        if (self::closeChezShopify($c, $o)) {
            return 'close chez Shopify';
        }
        $c->forceFill(['relances' => $c->relances + 1, 'relance_le' => now()])->save();
        $email = self::emailCommande($b, (int) $c->commande_id);
        if (! $email) {
            return 'sans e-mail';
        }
        try {
            Mail::to($email)->later(Diffusion::creneau(), new ShopifyRappel($c, self::limite($c), $c->relances >= 2));
        } catch (\Throwable $e) {
            Log::warning('Shopify : relance de '.$c->nom.' ('.$b->domaine.') non envoyée : '.$e->getMessage());

            return 'e-mail refusé';
        }

        return 'relancée';
    }

    /**
     * Annule chez Shopify une commande jamais payée, passé le délai choisi par le marchand. Le lien de paiement est
     * fermé d'abord ; un paiement en cours (Mobile Money à valider) fait attendre ; Shopify prévient le client.
     */
    public static function annuler(ShopifyCommande $c): string
    {
        if (self::synchroniser($c, 'annulation') === 'payée' || $c->refresh()->statut !== 'pending') {
            return 'déjà payée';
        }
        $b = $c->boutique;
        if (! $b || ! $b->jeton_acces || $b->desinstallee_le) {
            return 'boutique fermée';
        }
        $verrou = Cache::lock('shopify-commande-'.$c->id, 60);
        if (! $verrou->get()) {
            return 'déjà en cours';
        }
        $lien = $c->paymentLink;
        try {
            if ($lien && Transaction::where('payment_link_id', $lien->id)->where('status', 'pending')->where('created_at', '>', now()->subHours(24))->exists()) {
                return 'paiement en cours';
            }
            $lien?->forceFill(['active' => false])->save();
            // Payée juste avant la fermeture du lien : on la marque au lieu de l'annuler (après le verrou).
            if ($lien && Transaction::where('payment_link_id', $lien->id)->where('status', 'completed')->exists()) {
                $lien->forceFill(['active' => true])->save();
                $payee = true;
            } else {
                $payee = false;
                $o = self::lireCommande($b, (int) $c->commande_id);
                if (! $o) {
                    $lien?->forceFill(['active' => true])->save();

                    return 'commande illisible';
                }
                if (self::closeChezShopify($c, $o)) {
                    return 'close chez Shopify';
                }
                $h = (int) $b->annuler_apres;
                $r = self::graphql($b, 'mutation($id: ID!, $note: String) { orderCancel(orderId: $id, reason: OTHER, restock: true, notifyCustomer: true, staffNote: $note) { job { id } orderCancelUserErrors { code message } } }', [
                    'id'   => 'gid://shopify/Order/'.$c->commande_id,
                    'note' => 'Tchin : non payée '.($h % 24 === 0 ? ($h / 24).' jour'.($h > 24 ? 's' : '') : $h.' h').' après la commande, annulée automatiquement.',
                ]);
                $erreurs = $r['data']['orderCancel']['orderCancelUserErrors'] ?? [];
                if (isset($r['erreur']) || $erreurs || empty($r['data']['orderCancel'])) {
                    $lien?->forceFill(['active' => true])->save();
                    $c->forceFill(['erreur' => Str::limit('Annulation refusée : '.($r['erreur'] ?? (string) ($erreurs[0]['message'] ?? 'refus')), 250, '')])->save();

                    return 'annulation refusée';
                }
                $c->forceFill(['statut' => 'cancelled', 'annulee_le' => now(), 'erreur' => null])->save();
                Log::info('Shopify : commande '.$c->nom.' de '.$b->domaine.' annulée (non payée).');
            }
        } finally {
            $verrou->release();
        }

        return $payee ? self::synchroniser($c, 'annulation') : 'annulée';
    }
}
