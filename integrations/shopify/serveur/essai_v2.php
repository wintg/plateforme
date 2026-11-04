<?php
/**
 * Essai (4 nov. 2026) : modifier / annuler une demande Shopify (JSON), l'origine des paiements de l'extension WordPress
 * (WooCommerce, bouton WordPress) et leur affichage. Tout est annulé à la fin.
 *   sudo -u admin php /tmp/essai_v2.php
 */
require '/home/admin/domains/tchin.tech/tchin_app/vendor/autoload.php';
$app = require '/home/admin/domains/tchin.tech/tchin_app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\ApiApp;
use App\Models\ShopifyDemande;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Canaux;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
$appel = function (User $u, string $uri, array $corps) use ($http) {
    auth()->login($u);
    $r = Request::create($uri, 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], json_encode($corps));
    $r->setLaravelSession($s = app('session')->driver());
    $s->start();
    $r->headers->set('X-CSRF-TOKEN', $s->token());
    $rep = $http->handle($r);

    return $rep->getStatusCode().' '.(json_decode($rep->getContent(), true)['message'] ?? '(page)');
};

DB::beginTransaction();
try {
    $api = ApiApp::find(117);
    $u = $api->user;
    $d = ShopifyDemande::create(['user_id' => $u->id, 'domaine' => 'essai-v2.myshopify.com', 'statut' => 'nouvelle']);
    echo '1. modifier la demande : '.$appel($u, '/shopify/demandes/'.$d->id.'/modifier', ['app' => $api->id]).' · application #'.$d->refresh()->api_app_id."\n";
    echo '   modifier avec l’application d’un autre : '.$appel($u, '/shopify/demandes/'.$d->id.'/modifier', ['app' => 1])."\n";
    echo '   annuler la demande d’un autre : '.$appel(User::find(133), '/shopify/demandes/'.$d->id.'/annuler', [])."\n";
    echo '   annuler : '.$appel($u, '/shopify/demandes/'.$d->id.'/annuler', []).' · existe encore = '.(ShopifyDemande::whereKey($d->id)->exists() ? 'OUI' : 'non')."\n";

    $req = fn (string $agent, array $entetes = []) => tap(Request::create('/api/v1/payments', 'POST'), function ($r) use ($agent, $entetes) {
        $r->headers->set('User-Agent', $agent);
        foreach ($entetes as $k => $v) {
            $r->headers->set($k, $v);
        }
    });
    echo '2. origine : commande WooCommerce = '.var_export(Canaux::origine($req('TchinWooCommerce/1.1.1; https://boutique.tg/'), 'Commande n° 1234 · Ma boutique'), true)
        .' · bouton WordPress = '.var_export(Canaux::origine($req('TchinWooCommerce/1.1.1; https://site.tg/'), 'Don · Mon site'), true)
        .' · autre client de l’API = '.var_export(Canaux::origine($req('curl/8.0'), 'Commande n° 1'), true)
        .' · en-tête = '.var_export(Canaux::origine($req('MonApp/2', ['X-Tchin-Origine' => 'WooCommerce']), 'x'), true)."\n";

    // Un paiement WooCommerce et un paiement d'un bouton WordPress : leur affichage.
    foreach (['woocommerce' => 'Commande n° 1234 · Ma boutique', 'wordpress' => 'Don · Mon site'] as $genre => $titre) {
        $lien = $u->paymentLinks()->create(['api_app_id' => $api->id, 'token' => 'essaiv2'.substr(md5($genre), 0, 6), 'title' => $titre, 'amount' => 5000, 'is_fixed' => true, 'env' => 'sandbox', 'active' => true, 'kind' => $genre]);
        $tx = Transaction::create(['user_id' => $u->id, 'payment_link_id' => $lien->id, 'api_app_id' => $api->id, 'amount' => 5000, 'fee' => 200, 'net' => 4800, 'status' => 'completed', 'env' => 'sandbox', 'type' => 'payment', 'method' => 'moov-togo', 'country' => 'TG']);
        $a = App\Support\AffichageTransaction::pour($tx->load('paymentLink'));
        echo '3. '.$genre.' : « '.$a['titre'].' » · canal '.($a['canal'] ?? 'AUCUN').' · pastille '.basename((string) $a['pastille'])."\n";
    }
    $l = App\Services\ReleveTransactions::liste($u, ['canal' => 'woocommerce', 'mode' => 'tous']);
    echo '   Letou canal=woocommerce : '.$l['totaux']['operations'].' opération(s) · 1re '.($l['transactions'][0]['operation'] ?? '-')."\n";
} finally {
    DB::rollBack();
    echo 'Tout est annulé (rollback).'."\n";
}
