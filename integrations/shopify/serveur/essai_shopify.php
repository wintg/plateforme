<?php
/**
 * Essai du connecteur Shopify sans boutique Shopify : les réponses de Shopify sont simulées (Http::fake), le
 * paiement Tchin est vrai (mode test, application Démo #117).
 *   sudo -u admin php /tmp/essai_shopify.php preparer|synchroniser|signatures|nettoyer
 */
require '/home/admin/domains/tchin.tech/tchin_app/vendor/autoload.php';
$app = require '/home/admin/domains/tchin.tech/tchin_app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\ApiApp;
use App\Models\ShopifyBoutique;
use App\Models\ShopifyCommande;
use App\Services\Shopify;
use Illuminate\Support\Facades\Http;

config(['services.shopify.client_id' => 'essai', 'services.shopify.client_secret' => 'secret-essai']);
$domaine = 'essai-tchin.myshopify.com';
$quoi = $argv[1] ?? 'preparer';

$commande = fn ($statut = 'PENDING') => ['data' => ['order' => [
    'legacyResourceId' => '1001', 'name' => '#1001', 'test' => true, 'cancelledAt' => null, 'displayFinancialStatus' => $statut,
    'paymentGatewayNames' => ['Tchin'], 'statusPageUrl' => 'https://'.$domaine.'/12345/orders/abc/authenticate?key=x',
    'totalOutstandingSet' => ['shopMoney' => ['amount' => '15500.0', 'currencyCode' => 'XOF']],
]]];

if ($quoi === 'signatures') {
    $q = ['shop' => $domaine, 'timestamp' => (string) time(), 'host' => 'abc'];
    ksort($q);
    $q['hmac'] = hash_hmac('sha256', http_build_query($q, '', '&', PHP_QUERY_RFC3986), 'secret-essai');
    echo 'adresse bien signée : '.(Shopify::adresseSignee($q) ? 'acceptée' : 'REFUSÉE')."\n";
    $q['shop'] = 'autre.myshopify.com';
    echo 'adresse changée : '.(Shopify::adresseSignee($q) ? 'ACCEPTÉE' : 'refusée')."\n";
    $corps = '{"id":1001}';
    echo 'webhook bien signé : '.(Shopify::webhookSigne($corps, base64_encode(hash_hmac('sha256', $corps, 'secret-essai', true)), $domaine) ? 'accepté' : 'REFUSÉ')."\n";
    echo 'webhook changé : '.(Shopify::webhookSigne('{"id":1002}', base64_encode(hash_hmac('sha256', $corps, 'secret-essai', true)), $domaine) ? 'ACCEPTÉ' : 'refusé')."\n";
    // Une app personnalisée : acceptée pour SA boutique seulement.
    \App\Models\ShopifyApp::updateOrCreate(['client_id' => str_repeat('a', 32)], ['nom' => 'essai', 'client_secret' => 'secret-perso-essai-1234', 'domaine' => $domaine]);
    $q = ['shop' => $domaine, 'timestamp' => (string) time()];
    ksort($q);
    $q['hmac'] = hash_hmac('sha256', http_build_query($q, '', '&', PHP_QUERY_RFC3986), 'secret-perso-essai-1234');
    $a = Shopify::adresseSignee($q);
    echo 'app personnalisée, sa boutique : '.($a && $a['client_id'] === str_repeat('a', 32) ? 'acceptée (bonne app)' : 'REFUSÉE')."\n";
    $q2 = ['shop' => 'autre.myshopify.com', 'timestamp' => $q['timestamp']];
    ksort($q2);
    $q2['hmac'] = hash_hmac('sha256', http_build_query($q2, '', '&', PHP_QUERY_RFC3986), 'secret-perso-essai-1234');
    echo 'app personnalisée, autre boutique : '.(Shopify::adresseSignee($q2) ? 'ACCEPTÉE' : 'refusée')."\n";
    echo 'webhook de l\'app personnalisée : '.(($w = Shopify::webhookSigne($corps, base64_encode(hash_hmac('sha256', $corps, 'secret-perso-essai-1234', true)), $domaine)) && $w['client_id'] === str_repeat('a', 32) ? 'accepté (bonne app)' : 'REFUSÉ')."\n";
    \App\Models\ShopifyApp::where('client_id', str_repeat('a', 32))->delete();
    foreach (['Boutique.MyShopify.com', 'https://a-b.myshopify.com/', 'evil.com', 'x.myshopify.com.evil.com'] as $d) {
        echo 'domaine '.$d.' → '.(Shopify::domaine($d) ?? 'refusé')."\n";
    }
}

if ($quoi === 'preparer') {
    $api = ApiApp::find(117);
    $b = ShopifyBoutique::updateOrCreate(['domaine' => $domaine], ['user_id' => $api->user_id, 'api_app_id' => $api->id, 'jeton_acces' => 'jeton-essai',
        'nom' => 'Boutique essai', 'devise' => 'XOF', 'developpement' => true, 'mode' => 'test', 'installee_le' => now()]);
    $reponse = $commande();
    Http::fake(function () use (&$reponse) {
        return Http::response($reponse);
    });
    $r = Shopify::preparer($b, 1001);
    echo is_string($r) ? 'Refus : '.$r."
" : 'Commande '.$r->nom.' : '.$r->montant.' F, lien '.$r->paymentLink->url()." (".$r->paymentLink->env.")
";
    $r2 = Shopify::preparer($b, 1001);
    echo 'Deuxième fois, même lien : '.(! is_string($r2) && $r2->payment_link_id === $r->payment_link_id ? 'oui' : 'NON')."
";
    // Refus attendus
    $o = $commande()['data']['order'];
    $cas = [
        'Autre moyen'   => ['paymentGatewayNames' => ['Virement']],
        'En euros'      => ['totalOutstandingSet' => ['shopMoney' => ['amount' => '30', 'currencyCode' => 'EUR']]],
        'Annulée'       => ['cancelledAt' => '2026-11-04T10:00:00Z'],
        'Déjà payée'    => ['displayFinancialStatus' => 'PAID'],
        'Montant de 50' => ['totalOutstandingSet' => ['shopMoney' => ['amount' => '50', 'currencyCode' => 'XOF']]],
    ];
    $n = 1002;
    foreach ($cas as $nom => $change) {
        $reponse = ['data' => ['order' => array_merge($o, $change)]];
        echo $nom.' : '.(is_string($x = Shopify::preparer($b, $n++)) ? $x : 'PAS REFUSÉ')."
";
    }
    $reponse = $commande();
    echo 'Avant paiement : '.Shopify::synchroniser($r, 'essai')."\n";
}

if ($quoi === 'synchroniser') {
    $b = ShopifyBoutique::where('domaine', $domaine)->firstOrFail();
    $c = ShopifyCommande::where('shopify_boutique_id', $b->id)->where('commande_id', 1001)->firstOrFail();
    echo 'Avant : '.$c->statut.($c->erreur ? ' ('.$c->erreur.')' : '')."\n";
    Http::fake(function ($requete) use ($commande) {
        $q = (string) ($requete->data()['query'] ?? '');
        if (str_contains($q, 'orderMarkAsPaid')) {
            return Http::response(['data' => ['orderMarkAsPaid' => ['order' => ['displayFinancialStatus' => 'PAID'], 'userErrors' => []]]]);
        }
        if (str_contains($q, 'tagsAdd')) {
            return Http::response(['data' => ['tagsAdd' => ['userErrors' => []]]]);
        }

        return Http::response($commande());
    });
    echo 'Synchronisation : '.Shopify::synchroniser($c, 'essai')."\n";
    $c->refresh();
    echo 'Après : '.$c->statut.' · marquée le '.$c->marquee_le."\n";
    foreach (Http::recorded() as [$req]) {
        $q = (string) ($req->data()['query'] ?? '');
        echo '  appel : '.(str_contains($q, 'orderMarkAsPaid') ? 'orderMarkAsPaid '.json_encode((array) $req->data()['variables']) : (str_contains($q, 'tagsAdd') ? 'tagsAdd '.json_encode(((array) $req->data()['variables'])['tags']) : 'lecture de la commande'))."\n";
    }
    echo 'Encore une fois : '.Shopify::synchroniser($c, 'essai')."\n";
}

if ($quoi === 'nettoyer') {
    $b = ShopifyBoutique::where('domaine', $domaine)->first();
    if ($b) {
        foreach ($b->commandes as $c) {
            $c->paymentLink?->forceFill(['active' => false])->save();
        }
        $b->delete();
    }
    echo "Boutique d'essai supprimée.\n";
}
