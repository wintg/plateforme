<?php

namespace App\Services;

use App\Models\PaymentLink;
use App\Models\ShopifyBoutique;
use App\Models\ShopifyCommande;
use App\Models\Transaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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

    public static function idClient(): string
    {
        return (string) config('services.shopify.client_id');
    }

    private static function secret(): string
    {
        return (string) config('services.shopify.client_secret');
    }

    /** L'app est déclarée (clés de l'app du compte Shopify Partner dans .env). */
    public static function prete(): bool
    {
        return self::idClient() !== '' && self::secret() !== '';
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

    public static function urlAutorisation(string $domaine, string $etat): string
    {
        return 'https://'.$domaine.'/admin/oauth/authorize?'.http_build_query([
            'client_id'    => self::idClient(),
            'scope'        => self::PORTEES,
            'redirect_uri' => route('shopify.retour'),
            'state'        => $etat,
        ]);
    }

    /** La signature d'une adresse envoyée par Shopify (installation, ouverture de l'app) : HMAC-SHA256 hex des paramètres triés. */
    public static function adresseSignee(array $requete): bool
    {
        $hmac = (string) ($requete['hmac'] ?? '');
        if ($hmac === '' || self::secret() === '') {
            return false;
        }
        unset($requete['hmac'], $requete['signature']);
        ksort($requete);
        $morceaux = [];
        foreach ($requete as $k => $v) {
            $morceaux[] = $k.'='.(is_array($v) ? '["'.implode('", "', $v).'"]' : $v);
        }
        $ts = (int) ($requete['timestamp'] ?? 0);

        return hash_equals(hash_hmac('sha256', implode('&', $morceaux), self::secret()), Str::lower($hmac))
            && abs(time() - $ts) < 86400;
    }

    /** La signature d'un webhook de Shopify : HMAC-SHA256 en base64 du corps brut. */
    public static function webhookSigne(string $corps, ?string $entete): bool
    {
        if (! $entete || self::secret() === '') {
            return false;
        }

        return hash_equals(base64_encode(hash_hmac('sha256', $corps, self::secret(), true)), $entete);
    }

    /** Échange le code de l'installation contre le jeton d'accès (hors ligne) de la boutique. */
    public static function echangerCode(string $domaine, string $code): ?array
    {
        $r = Http::timeout(15)->asJson()->post('https://'.$domaine.'/admin/oauth/access_token', [
            'client_id'     => self::idClient(),
            'client_secret' => self::secret(),
            'code'          => $code,
        ]);
        if (! $r->successful() || ! is_string($r->json('access_token'))) {
            Log::warning('Shopify : échange du code refusé pour '.$domaine.' ('.$r->status().')');

            return null;
        }

        return ['jeton' => $r->json('access_token'), 'portees' => (string) $r->json('scope')];
    }

    // ------------------------------------------------------------------ l'API de Shopify

    /** Un appel GraphQL à l'API Admin de la boutique. Rend ['data' => …] ou ['erreur' => '…']. */
    public static function graphql(ShopifyBoutique $b, string $requete, array $variables = []): array
    {
        if (! $b->jeton_acces) {
            return ['erreur' => 'Boutique non installée.'];
        }
        $r = Http::timeout(20)->withHeaders(['X-Shopify-Access-Token' => $b->jeton_acces])->asJson()
            ->post('https://'.$b->domaine.'/admin/api/'.self::VERSION.'/graphql.json', ['query' => $requete, 'variables' => (object) $variables]);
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
        $r = self::graphql($b, 'query($id: ID!) { order(id: $id) { legacyResourceId name test cancelledAt displayFinancialStatus paymentGatewayNames statusPageUrl totalOutstandingSet { shopMoney { amount currencyCode } } } }', ['id' => 'gid://shopify/Order/'.$id]);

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
                'return_url'       => $o['statusPageUrl'],
                'cancel_url'       => $o['statusPageUrl'],
                'callback_url'     => route('shopify.tchin'),
                'payment_methods'  => $app->moyensPaiement(),
            ]);
        }

        return ShopifyCommande::updateOrCreate(
            ['shopify_boutique_id' => $b->id, 'commande_id' => $id],
            ['nom' => Str::limit((string) $o['name'], 38, ''), 'montant' => $montant, 'payment_link_id' => $lien->id, 'statut' => 'pending',
                'mode' => $b->mode === 'live' ? 'live' : 'test', 'page_commande' => Str::limit((string) $o['statusPageUrl'], 495, ''), 'erreur' => null]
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
}
