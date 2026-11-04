<?php

namespace App\Services;

use App\Models\LienRetrait;
use App\Models\PaymentLink;
use App\Models\ShopifyBoutique;
use App\Models\ShopifySession;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Shopify (4 nov. 2026) : l'app OFFICIELLE « Tchin », dans la caisse de Shopify (programme Payments Partner, extension
 * de paiement « offsite »). Prête à brancher dès que Shopify accepte Wintg : clés dans .env (SHOPIFY_PAIEMENTS_*),
 * extension dans travail/integrations/shopify/paiements/.
 *
 * Paiement : Shopify envoie une session (mTLS) → Tchin crée un lien de paiement (application du marchand, mode test si
 * Shopify le demande) et renvoie son adresse → le client paie → Tchin relit le paiement dans sa base → la session est
 * résolue chez Shopify (paymentSessionResolve) et le client renvoyé à la page que donne Shopify.
 * Mobile Money à valider sur le téléphone : la session passe « en attente » (paymentSessionPending), puis résolue ou
 * rejetée. Le client qui renonce repart par l'adresse d'annulation de Shopify (jamais de rejet pour un abandon).
 *
 * Remboursement (règle décidée le 4 nov. 2026, Shopify seulement) : le client récupère la part qui avait été créditée
 * au marchand (paiement moins les frais Tchin, lus dans la transaction), au prorata d'un remboursement partiel, MOINS
 * les frais du moyen par lequel il la reçoit, tels qu'ils sont en base au moment du remboursement :
 *  PAR LE MÊME MOYEN que le paiement (demandé le 4 nov. 2026) :
 *  - compte Tchin : remboursé sur ce compte (EnvoisComptes::rembourserArgent, tarif « transfert vers un autre compte ») ;
 *  - Mobile Money : versé au numéro et au réseau qui ont payé (RetraitsArgent, frais de retrait du réseau) ; numéro
 *    inconnu : lien de retrait Mobile Money du même pays ;
 *  - crypto : la même crypto (part de ce qui a été crédité), lien de retrait crypto où le client donne son adresse
 *    (taux de retrait crypto + frais réels du réseau).
 * Quand l'argent est parti : refundSessionResolve ; impossible ou échoué : refundSessionReject avec un message.
 */
class ShopifyPaiements
{
    public const PORTEES = 'write_payment_gateways,write_payment_sessions';

    /** Le client a 30 jours pour récupérer un remboursement ; ensuite le lien est annulé et Shopify prévenu. */
    public const JOURS_REMBOURSEMENT = 30;

    /** L'app officielle (clés dans .env), ou null tant que Shopify ne l'a pas acceptée. */
    public static function app(): ?array
    {
        $id = (string) config('services.shopify_paiements.client_id');
        $secret = (string) config('services.shopify_paiements.client_secret');

        return $id !== '' && $secret !== '' ? ['client_id' => $id, 'secret' => $secret, 'sorte' => 'paiements'] : null;
    }

    // ------------------------------------------------------------------ l'appel vient bien de Shopify (mTLS)

    /**
     * Shopify signe ses appels par un certificat client (mTLS). Le serveur web le vérifie (OpenLiteSpeed, « Client
     * Verification ») ; ici on exige en plus qu'il l'ait vérifié ET qu'il vienne de l'autorité de Shopify : un appel
     * arrivé par un autre hôte (sans vérification) est refusé. Si le serveur web passe le certificat brut, sa chaîne
     * est vérifiée ici contre l'autorité de Shopify (storage/app/shopify/autorite.pem).
     */
    public static function mtls(Request $r): bool
    {
        if (config('services.shopify_paiements.mtls') === false && app()->runningInConsole()) {
            return true; // essais en console seulement (essai_paiements.php)
        }
        $verifie = (string) $r->server('SSL_CLIENT_VERIFY');
        $emetteur = (string) $r->server('SSL_CLIENT_I_DN');
        if ($verifie === 'SUCCESS' && str_contains($emetteur, 'Shopify Payments Platform')) {
            return true;
        }
        $cert = (string) $r->server('SSL_CLIENT_CERT');
        $autorite = storage_path('app/shopify/autorite.pem');
        if ($cert !== '' && is_file($autorite)) {
            $x = @openssl_x509_read($cert);
            $emis = $x ? (openssl_x509_parse($x)['issuer']['CN'] ?? '') : '';

            return $x && str_contains((string) $emis, 'Shopify Payments Platform')
                && openssl_x509_checkpurpose($x, X509_PURPOSE_SSL_CLIENT, [$autorite]) === true;
        }

        return false;
    }

    // ------------------------------------------------------------------ l'API « Payments Apps » de Shopify

    public static function graphql(ShopifyBoutique $b, string $requete, array $variables = []): array
    {
        return Shopify::graphql($b, $requete, $variables, 'payments_apps');
    }

    /** La boutique est prête à encaisser avec Tchin (après la liaison au compte) : paymentsAppConfigure. */
    public static function configurer(ShopifyBoutique $b): bool
    {
        $r = self::graphql($b, 'mutation($h: String, $ready: Boolean!) { paymentsAppConfigure(externalHandle: $h, ready: $ready) { userErrors { field message } } }', [
            'h' => 'tchin-'.$b->user_id.'-'.$b->api_app_id, 'ready' => true,
        ]);
        $erreurs = $r['data']['paymentsAppConfigure']['userErrors'] ?? [];
        if (isset($r['erreur']) || $erreurs) {
            Log::warning('Shopify paiements : configuration refusée pour '.$b->domaine.' : '.($r['erreur'] ?? json_encode($erreurs)));

            return false;
        }

        return true;
    }

    /** Après la liaison : la page des réglages de Tchin dans l'administration Shopify (activer, mode test). */
    public static function pageShopify(ShopifyBoutique $b): string
    {
        return 'https://'.$b->domaine.'/services/payments_partners/gateways/'.$b->client_id.'/settings';
    }

    // ------------------------------------------------------------------ la session de paiement

    /** Rend [code HTTP, corps]. Idempotente : la même session rend le même lien. */
    public static function session(ShopifyBoutique $b, array $d): array
    {
        $id = (string) ($d['id'] ?? '');
        $gid = (string) ($d['gid'] ?? '');
        if ($id === '' || strlen($id) > 120 || ! str_starts_with($gid, 'gid://shopify/PaymentSession/')) {
            return [422, ['error' => 'Session invalide.']];
        }
        $existante = ShopifySession::where('sorte', 'paiement')->where('shopify_id', $id)->first();
        if ($existante) {
            return (int) $existante->shopify_boutique_id === (int) $b->id && $existante->paymentLink
                ? [201, ['redirect_url' => $existante->paymentLink->url()]]
                : [409, ['error' => 'Session déjà utilisée.']];
        }
        if (! $b->prete()) {
            return [422, ['error' => 'Tchin n’est pas encore relié à un compte Tchin pour cette boutique.']];
        }
        if (($d['kind'] ?? 'sale') !== 'sale') {
            return [422, ['error' => 'Tchin encaisse en une fois (pas d’autorisation).']];
        }
        if (($d['currency'] ?? '') !== 'XOF') {
            return [422, ['error' => 'Tchin encaisse en franc CFA (XOF).']];
        }
        $brut = (float) ($d['amount'] ?? 0);
        $montant = (int) round($brut);
        if (abs($brut - $montant) > 0.001 || $montant < 100 || $montant > 100000000) {
            return [422, ['error' => 'Avec Tchin, un paiement va de 100 F à 100 000 000 F, sans centimes.']];
        }
        $annuler = (string) ($d['payment_method']['data']['cancel_url'] ?? '');
        if (! str_starts_with($annuler, 'https://') || strlen($annuler) > 2048) {
            $annuler = 'https://'.$b->domaine;
        }
        $email = trim((string) ($d['customer']['email'] ?? ''));
        $test = (bool) ($d['test'] ?? false);
        $app = $b->apiApp;
        $jeton = Str::random(40);
        do {
            $token = Str::lower(Str::random(14));
        } while (PaymentLink::where('token', $token)->exists());
        $titre = 'Commande · '.($b->nom ?: $b->domaine);
        $lien = $app->user->paymentLinks()->create([
            'api_app_id'       => $app->id,
            'token'            => $token,
            'title'            => Str::limit($titre, 120, ''),
            'description'      => Str::limit($titre, 250, ''),
            'amount'           => $montant,
            'is_fixed'         => true,
            'fees_on_customer' => (bool) $app->fees_on_customer,
            'env'              => $test ? 'sandbox' : 'live',
            'active'           => true,
            'return_url'       => route('shopify.paiements.retour', ['jeton' => $jeton]),
            'cancel_url'       => $annuler,
            'callback_url'     => route('shopify.tchin'),
            'payment_methods'  => $app->moyensPaiement(),
            'kind'             => 'shopify',
        ]);
        ShopifySession::create([
            'shopify_boutique_id' => $b->id, 'sorte' => 'paiement', 'shopify_id' => $id, 'gid' => $gid,
            'groupe' => Str::limit((string) ($d['group'] ?? ''), 118, '') ?: null, 'jeton' => $jeton, 'montant' => $montant,
            'test' => $test, 'payment_link_id' => $lien->id, 'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
            'annuler_url' => $annuler, 'statut' => 'ouverte',
        ]);

        return [201, ['redirect_url' => $lien->url()]];
    }

    /**
     * Relit le paiement de la session dans la base de Tchin et prévient Shopify : payé → résolue ; Mobile Money à
     * valider et client revenu ($attendre) → en attente ; échoué alors qu'elle était en attente → rejetée.
     */
    public static function suivre(ShopifySession $s, string $source, bool $attendre = false): string
    {
        $verrou = Cache::lock('shopify-session-'.$s->id, 30);
        if (! $verrou->get()) {
            return 'déjà en cours';
        }
        try {
            $s->refresh();
            if (in_array($s->statut, ['resolue', 'rejetee'], true)) {
                return $s->statut;
            }
            $b = $s->boutique;
            $lien = $s->paymentLink;
            $tx = $lien ? Transaction::where('payment_link_id', $lien->id)->latest('id')->first() : null;
            if ($tx && $tx->status === 'completed') {
                if ((int) $lien->amount !== (int) $s->montant || ($lien->env === 'live') === (bool) $s->test) {
                    $s->forceFill(['erreur' => 'Montant ou mode différent : à vérifier.'])->save();
                    Log::warning('Shopify paiements : session '.$s->id.' payée mais montant ou mode différent.');

                    return 'à vérifier';
                }
                $r = self::graphql($b, 'mutation($id: ID!) { paymentSessionResolve(id: $id) { paymentSession { id nextAction { action context { ... on PaymentSessionActionsRedirect { redirectUrl } } } } userErrors { field message } } }', ['id' => $s->gid]);

                return self::apres($s, $r, 'paymentSessionResolve', 'resolue', $source);
            }
            if ($tx && $tx->status === 'pending' && $attendre && $s->statut === 'ouverte') {
                $expire = now()->addDay();
                $r = self::graphql($b, 'mutation($id: ID!, $exp: DateTime!) { paymentSessionPending(id: $id, pendingExpiresAt: $exp, reason: BUYER_ACTION_REQUIRED) { paymentSession { id nextAction { action context { ... on PaymentSessionActionsRedirect { redirectUrl } } } } userErrors { field message } } }', [
                    'id' => $s->gid, 'exp' => $expire->toIso8601String(),
                ]);
                $s->forceFill(['attente_expire' => $expire])->save();

                return self::apres($s, $r, 'paymentSessionPending', 'en_attente', $source);
            }
            $echec = $tx && in_array($tx->status, ['failed', 'cancelled'], true);
            if ($s->statut === 'en_attente' && ($echec || ($s->attente_expire && $s->attente_expire->isPast()))) {
                $r = self::graphql($b, 'mutation($id: ID!, $raison: PaymentSessionRejectionReasonInput!) { paymentSessionReject(id: $id, reason: $raison) { paymentSession { id nextAction { action context { ... on PaymentSessionActionsRedirect { redirectUrl } } } } userErrors { field message } } }', [
                    'id' => $s->gid, 'raison' => ['code' => 'PROCESSING_ERROR', 'merchantMessage' => 'Paiement Tchin non abouti (Mobile Money non validé).'],
                ]);
                $lien?->forceFill(['active' => false])->save();

                return self::apres($s, $r, 'paymentSessionReject', 'rejetee', $source);
            }

            return $s->statut;
        } finally {
            $verrou->release();
        }
    }

    /** Enregistre la réponse de Shopify à une mutation de session (et la page où renvoyer le client). */
    private static function apres(ShopifySession $s, array $r, string $mutation, string $statut, string $source): string
    {
        $erreurs = $r['data'][$mutation]['userErrors'] ?? [];
        if (isset($r['erreur']) || $erreurs || empty($r['data'][$mutation])) {
            $s->forceFill(['erreur' => Str::limit($mutation.' : '.($r['erreur'] ?? (string) ($erreurs[0]['message'] ?? 'refus')), 250, '')])->save();

            return 'erreur';
        }
        $suite = $r['data'][$mutation]['paymentSession']['nextAction']['context']['redirectUrl'] ?? null;
        $s->forceFill(['statut' => $statut, 'suite_url' => $suite ?: $s->suite_url, 'erreur' => null])->save();
        Log::info('Shopify paiements : session '.$s->id.' '.$statut.' ('.$source.').');

        return $statut;
    }

    // ------------------------------------------------------------------ le remboursement

    /** La session de remboursement : enregistrée (201), puis le lien de retrait du client. Idempotente. */
    public static function remboursement(ShopifyBoutique $b, array $d): array
    {
        $id = (string) ($d['id'] ?? '');
        $gid = (string) ($d['gid'] ?? '');
        if ($id === '' || strlen($id) > 120 || ! str_starts_with($gid, 'gid://shopify/RefundSession/')) {
            return [422, ['error' => 'Session invalide.']];
        }
        if (ShopifySession::where('sorte', 'remboursement')->where('shopify_id', $id)->exists()) {
            return [201, []];
        }
        $r = ShopifySession::create([
            'shopify_boutique_id' => $b->id, 'sorte' => 'remboursement', 'shopify_id' => $id, 'gid' => $gid,
            'paiement_id' => Str::limit((string) ($d['payment_id'] ?? ''), 118, ''), 'montant' => (int) round((float) ($d['amount'] ?? 0)),
            'test' => (bool) ($d['test'] ?? false), 'statut' => 'ouverte',
        ]);
        if (($d['currency'] ?? 'XOF') !== 'XOF') {
            self::rejeterRemboursement($r, 'Tchin rembourse en franc CFA (XOF) seulement.');
        } else {
            self::rembourser($r);
        }

        return [201, []];
    }

    /** La part créditée au marchand pour ce remboursement (avant les frais de retrait, pris par le lien). */
    public static function part(int $rembourse, int $paye, int $credite): int
    {
        return $paye > 0 ? (int) floor($credite * min($rembourse, $paye) / $paye) : 0;
    }

    /**
     * Rembourse par le MÊME moyen que le paiement (demandé le 4 nov. 2026) : compte Tchin → ce compte ; Mobile Money →
     * le numéro et le réseau qui ont payé ; crypto → la même crypto. Les frais sont ceux de la base au moment du
     * remboursement (tarif entre comptes, frais de retrait du réseau, taux de retrait crypto + réseau).
     */
    public static function rembourser(ShopifySession $r): string
    {
        $b = $r->boutique;
        $p = ShopifySession::where('sorte', 'paiement')->where('shopify_boutique_id', $b->id)->where('shopify_id', $r->paiement_id)->first();
        $tx = $p?->payment_link_id ? Transaction::where('payment_link_id', $p->payment_link_id)->where('status', 'completed')->latest('id')->first() : null;
        if (! $p || ! $tx || $p->statut !== 'resolue') {
            return self::rejeterRemboursement($r, 'Paiement Tchin introuvable pour ce remboursement.');
        }
        $deja = (int) ShopifySession::where('sorte', 'remboursement')->where('paiement_id', $p->shopify_id)->where('id', '!=', $r->id)
            ->whereIn('statut', ['ouverte', 'en_attente', 'resolue'])->sum('montant');
        if ($r->montant < 1 || $r->montant + $deja > $p->montant) {
            return self::rejeterRemboursement($r, 'Le remboursement dépasse ce qui a été payé avec Tchin.');
        }
        $credite = (int) ($tx->net ?: max(0, (int) $tx->amount - (int) $tx->fee));
        $part = self::part($r->montant, (int) $p->montant, $credite);

        return match (self::moyenRemboursement($tx)) {
            'compte' => self::rembourserCompte($r, $tx, $part),
            'crypto' => self::rembourserCrypto($r, $p, $tx, $part),
            default  => self::rembourserMobile($r, $p, $tx, $part),
        };
    }

    /** Le moyen du remboursement, celui du paiement : compte (Tchin), crypto, ou mobile (Mobile Money). */
    public static function moyenRemboursement(Transaction $tx): string
    {
        if ($tx->method === 'tchin') {
            return 'compte';
        }
        if ($tx->crypto_devise && str_starts_with((string) $tx->method, 'crypto-')) {
            return 'crypto';
        }

        return 'mobile';
    }

    /**
     * Mobile Money : versé directement au numéro et au réseau qui ont payé (RetraitsArgent, frais du réseau pris dans le
     * montant). Numéro inconnu (paiement par QR ou par redirection) : un lien de retrait Mobile Money du même pays.
     */
    public static function rembourserMobile(ShopifySession $r, ShopifySession $p, Transaction $tx, int $part): string
    {
        $b = $r->boutique;
        if ($part < RetraitsArgent::MINIMUM) {
            return self::rejeterRemboursement($r, 'Montant trop petit pour un remboursement Mobile Money (minimum '.RetraitsArgent::MINIMUM.' F).');
        }
        $pays = strtoupper((string) $tx->country);
        $telephone = trim((string) $tx->customer_phone);
        if ($telephone !== '' && RetraitsArgent::verse($pays, (string) $tx->method)) {
            if ($r->test) {
                // Mode test : rien ne part, le remboursement est seulement noté.
                $r->forceFill(['rembourse' => $part, 'statut' => 'en_attente', 'erreur' => null])->save();

                return self::resoudreRemboursement($r);
            }
            try {
                $v = RetraitsArgent::demander($b->user, ['source' => $pays, 'reception' => $pays, 'methode' => (string) $tx->method,
                    'telephone' => $telephone, 'montant' => $part, 'cle' => 'shopify_'.sha1($r->shopify_id)]);
            } catch (\DomainException $e) {
                return self::rejeterRemboursement($r, $e->getMessage());
            }
            $r->forceFill(['retrait_jeton' => $v->jeton, 'rembourse' => $part, 'statut' => 'en_attente', 'erreur' => null])->save();
            Log::info('Shopify paiements : remboursement '.$r->id.' de '.$b->domaine.' versé au numéro qui a payé ('.$part.' F).');

            return 'versement lancé';
        }

        return self::rembourserParLien($r, $p, ['moyen' => 'momo', 'pays' => $pays, 'montant' => $part], $part,
            'Indiquez votre numéro Mobile Money : les frais de retrait sont pris dans le montant.');
    }

    /** Crypto : la même crypto, la part de ce qui avait été crédité ; le client donne son adresse (lien de retrait crypto). */
    public static function rembourserCrypto(ShopifySession $r, ShopifySession $p, Transaction $tx, int $part): string
    {
        $devise = strtoupper((string) $tx->crypto_devise);
        if (! isset(DepotsCrypto::DEVISES[$devise])) {
            return self::rejeterRemboursement($r, 'Crypto '.$devise.' non prise en charge pour un remboursement : remboursez le client directement.');
        }
        // Arrondi au millionième inférieur, sans l'erreur des nombres à virgule (16,4 × ½ = 8,2 et pas 8,199999).
        $unites = floor(round((float) $tx->crypto_montant * min($r->montant, $p->montant) / max(1, (int) $p->montant) * 1_000_000, 3)) / 1_000_000;

        return self::rembourserParLien($r, $p, ['moyen' => 'crypto', 'devise' => $devise, 'montant' => $unites], $part,
            'Indiquez votre adresse '.$devise.' : les frais de retrait (réseau compris) sont pris dans le montant.');
    }

    /** Le lien de retrait du remboursement, limité au moyen du paiement, envoyé à l'e-mail du client. */
    private static function rembourserParLien(ShopifySession $r, ShopifySession $p, array $moyen, int $part, string $consigne): string
    {
        $b = $r->boutique;
        if (! $p->email) {
            return self::rejeterRemboursement($r, 'E-mail du client inconnu : remboursez-le directement.');
        }
        try {
            $lien = LiensRetrait::enregistrer($b->user, $moyen + [
                'email'        => $p->email,
                'env'          => $r->test ? 'sandbox' : 'live',
                'titre'        => Str::limit('Remboursement · '.($b->nom ?: $b->domaine), 120, ''),
                'message'      => 'Remboursement de votre commande chez '.($b->nom ?: $b->domaine).'. '.$consigne,
                'external_ref' => 'shopify:'.$r->shopify_id,
            ]);
        } catch (\DomainException $e) {
            return self::rejeterRemboursement($r, $e->getMessage());
        }
        $r->forceFill(['lien_retrait_id' => $lien->id, 'rembourse' => $part, 'statut' => 'en_attente', 'erreur' => null])->save();
        Log::info('Shopify paiements : remboursement '.$r->id.' de '.$b->domaine.' : lien de retrait #'.$lien->id.' ('.$moyen['moyen'].').');

        return 'lien envoyé';
    }

    /** Le client qui a payé avec son compte Tchin : le compte d'où est parti l'argent (sa transaction « _out »). */
    public static function payeurTchin(Transaction $tx): ?\App\Models\User
    {
        if (! $tx->provider_token) {
            return null;
        }
        $out = Transaction::where('provider_token', $tx->provider_token.'_out')->where('type', 'transfer_out')->first();

        return $out ? \App\Models\User::find($out->user_id) : null;
    }

    /** Remboursement sur le compte Tchin du client (EnvoisComptes, sans Tchin PIN : le marchand a cliqué « Rembourser »). */
    public static function rembourserCompte(ShopifySession $r, Transaction $tx, int $part): string
    {
        $b = $r->boutique;
        if ($r->test) {
            // Mode test : rien ne bouge, le remboursement est seulement noté.
            $r->forceFill(['rembourse' => $part, 'statut' => 'en_attente', 'erreur' => null])->save();

            return self::resoudreRemboursement($r);
        }
        $payeur = self::payeurTchin($tx);
        if (! $payeur) {
            return self::rejeterRemboursement($r, 'Compte Tchin du client introuvable : remboursez-le directement.');
        }
        try {
            EnvoisComptes::rembourserArgent($b->user, $payeur, (string) $tx->country, $part, 'shopify_'.sha1($r->shopify_id), 'shopify');
        } catch (\DomainException $e) {
            return self::rejeterRemboursement($r, $e->getMessage());
        }
        $r->forceFill(['rembourse' => $part, 'statut' => 'en_attente', 'erreur' => null])->save();
        Log::info('Shopify paiements : remboursement '.$r->id.' de '.$b->domaine.' sur le compte Tchin #'.$payeur->id.' ('.$part.' F).');

        return self::resoudreRemboursement($r);
    }

    /** L'argent est parti : Shopify est prévenu (refundSessionResolve). Réessayé par shopify:paiements s'il ne répond pas. */
    public static function resoudreRemboursement(ShopifySession $r): string
    {
        $res = self::graphql($r->boutique, 'mutation($id: ID!) { refundSessionResolve(id: $id) { refundSession { id } userErrors { field message } } }', ['id' => $r->gid]);
        $erreurs = $res['data']['refundSessionResolve']['userErrors'] ?? [];
        if (isset($res['erreur']) || $erreurs) {
            $r->forceFill(['erreur' => Str::limit('refundSessionResolve : '.($res['erreur'] ?? (string) ($erreurs[0]['message'] ?? 'refus')), 250, '')])->save();

            return 'erreur';
        }
        $r->forceFill(['statut' => 'resolue', 'erreur' => null])->save();

        return 'resolue';
    }

    /** Le remboursement en cours : retrait fait → résolu ; échoué, annulé ou jamais récupéré → rejeté. */
    public static function suivreRemboursement(ShopifySession $r): string
    {
        if ($r->statut !== 'en_attente') {
            return $r->statut;
        }
        // Versé au numéro Mobile Money qui a payé : selon le versement.
        if ($r->retrait_jeton) {
            $v = \App\Models\RetraitArgent::where('jeton', $r->retrait_jeton)->first(['statut', 'motif']);
            if ($v?->statut === 'reussi') {
                return self::resoudreRemboursement($r);
            }
            if ($v?->statut === 'echoue') {
                return self::rejeterRemboursement($r, 'Le versement au client a échoué'.($v->motif ? ' ('.$v->motif.')' : '').' : l’argent est revenu sur votre solde.');
            }

            return 'en_attente';
        }
        // Remboursé sur un compte Tchin : l'argent est déjà parti, il reste à prévenir Shopify.
        if (! $r->lien_retrait_id && $r->rembourse) {
            return self::resoudreRemboursement($r);
        }
        $l = $r->lien_retrait_id ? LienRetrait::find($r->lien_retrait_id) : null;
        if (! $l) {
            return self::rejeterRemboursement($r, 'Lien de retrait introuvable.');
        }
        if ($l->statut === 'paye') {
            return self::resoudreRemboursement($r);
        }
        if (in_array($l->statut, ['echoue', 'annule'], true)) {
            return self::rejeterRemboursement($r, 'Le retrait du client n’a pas abouti.');
        }
        if ($l->statut === 'ouvert' && $r->created_at->lt(now()->subDays(self::JOURS_REMBOURSEMENT))) {
            try {
                LiensRetrait::annuler($l);
            } catch (\DomainException) {
                return 'en_attente'; // le client vient de le lancer
            }

            return self::rejeterRemboursement($r, 'Le client n’a pas récupéré son remboursement en '.self::JOURS_REMBOURSEMENT.' jours.');
        }

        return 'en_attente';
    }

    public static function rejeterRemboursement(ShopifySession $r, string $message): string
    {
        $res = self::graphql($r->boutique, 'mutation($id: ID!, $raison: RefundSessionRejectionReasonInput!) { refundSessionReject(id: $id, reason: $raison) { refundSession { id } userErrors { field message } } }', [
            'id' => $r->gid, 'raison' => ['code' => 'PROCESSING_ERROR', 'merchantMessage' => Str::limit($message, 250, '')],
        ]);
        $erreurs = $res['data']['refundSessionReject']['userErrors'] ?? [];
        $ok = ! isset($res['erreur']) && ! $erreurs;
        $r->forceFill(['statut' => $ok ? 'rejetee' : $r->statut, 'erreur' => Str::limit($message.($ok ? '' : ' (Shopify pas encore prévenu)'), 250, '')])->save();

        return $ok ? 'rejetee' : 'erreur';
    }
}
