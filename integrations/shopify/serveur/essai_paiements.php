<?php
/**
 * Essai de l'app officielle Shopify (4 nov. 2026) : sessions de paiement et de remboursement, mTLS, adresses HTTP.
 * Shopify est simulé (Http::fake), aucun e-mail ne part (Mail::fake), et TOUT est annulé à la fin (transaction).
 *   sudo -u admin php /tmp/essai_paiements.php
 */
require '/home/admin/domains/tchin.tech/tchin_app/vendor/autoload.php';
$app = require '/home/admin/domains/tchin.tech/tchin_app/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\ApiApp;
use App\Models\LienRetrait;
use App\Models\ShopifyBoutique;
use App\Models\ShopifySession;
use App\Models\Transaction;
use App\Services\RetraitsArgent;
use App\Services\ShopifyPaiements;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

$domaine = 'essai-paiements.myshopify.com';
$oui = fn ($v) => $v ? 'oui' : 'NON';
$n = 0;
$nouvelleId = function () use (&$n) {
    $n++;

    return 'essai-'.$n.'-'.bin2hex(random_bytes(4));
};

DB::beginTransaction();
try {
    Mail::fake();
    config(['services.shopify_paiements.client_id' => str_repeat('b', 32), 'services.shopify_paiements.client_secret' => 'secret-paiements-essai', 'services.shopify_paiements.mtls' => false]);
    $api = ApiApp::find(117);
    $api->user->forceFill(['kyc_status' => 'approved'])->save(); // dans la transaction : annulé à la fin
    $b = ShopifyBoutique::create(['domaine' => $domaine, 'sorte' => 'paiements', 'client_id' => str_repeat('b', 32), 'user_id' => $api->user_id,
        'api_app_id' => $api->id, 'jeton_acces' => 'jeton-essai', 'nom' => 'Boutique paiements', 'devise' => 'XOF', 'mode' => 'test', 'installee_le' => now()]);

    $appels = [];
    Http::fake(function ($req) use (&$appels) {
        $q = (string) ($req->data()['query'] ?? '');
        preg_match('/\{\s*(\w+)\(/', $q, $m);
        $mutation = $m[1] ?? '?';
        // Hors Shopify (avis Telegram, push…), seul l'hôte : jamais l'adresse entière (elle peut contenir une clé).
        $appels[] = str_ends_with((string) parse_url($req->url(), PHP_URL_HOST), 'myshopify.com') ? $mutation.' → '.parse_url($req->url(), PHP_URL_PATH) : 'avis → '.parse_url($req->url(), PHP_URL_HOST);
        $session = ['paymentSession' => ['id' => 'x', 'nextAction' => ['action' => 'REDIRECT', 'context' => ['redirectUrl' => 'https://'.'essai-paiements.myshopify.com/checkouts/suite']]], 'userErrors' => []];

        return Http::response(['data' => [$mutation => str_starts_with($mutation, 'payment') && $mutation !== 'paymentsAppConfigure' ? $session : ['userErrors' => []]]]);
    });

    $corps = fn ($id, $montant, $extra = []) => array_merge([
        'id' => $id, 'gid' => 'gid://shopify/PaymentSession/'.$id, 'group' => 'groupe-'.$id, 'amount' => (string) $montant, 'currency' => 'XOF',
        'test' => true, 'kind' => 'sale', 'customer' => ['email' => 'client@exemple.test'], 'payment_method' => ['type' => 'offsite', 'data' => ['cancel_url' => 'https://'.'essai-paiements.myshopify.com/checkouts/annuler']],
    ], $extra);

    // 1. Session de paiement, puis la même (idempotence), puis des refus.
    $id1 = $nouvelleId();
    [$c, $r] = ShopifyPaiements::session($b, $corps($id1, '10000.00'));
    echo '1. session : '.$c.' '.json_encode($r)."\n";
    [$c2, $r2] = ShopifyPaiements::session($b, $corps($id1, '10000.00'));
    echo '   même session : '.$c2.' même lien = '.$oui($r2 === $r)."\n";
    foreach (['en euros' => ['currency' => 'EUR'], 'centimes' => ['amount' => '1000.50'], 'autorisation' => ['kind' => 'authorization'], '50 F' => ['amount' => '50.00']] as $nom => $x) {
        [$cx, $rx] = ShopifyPaiements::session($b, $corps($nouvelleId(), '1000.00', $x));
        echo '   '.$nom.' : '.$cx.' '.($rx['error'] ?? '')."\n";
    }
    $s1 = ShopifySession::where('shopify_id', $id1)->first();
    echo '   lien : '.$s1->paymentLink->env.', '.$s1->paymentLink->amount.' F, retour '.parse_url($s1->paymentLink->return_url, PHP_URL_PATH)."\n";

    // 2. Payé (frais Tchin de 4 %) : la session est résolue chez Shopify.
    Transaction::create(['user_id' => $api->user_id, 'payment_link_id' => $s1->payment_link_id, 'api_app_id' => $api->id, 'amount' => 10000, 'fee' => 400, 'net' => 9600, 'status' => 'completed', 'env' => 'sandbox', 'type' => 'payment', 'country' => 'TG']);
    echo '2. suivi : '.ShopifyPaiements::suivre($s1, 'essai').' · suite = '.$s1->refresh()->suite_url."\n";
    echo '   encore : '.ShopifyPaiements::suivre($s1, 'essai')."\n";

    // 3. Mobile Money à valider : en attente, puis échec : rejetée.
    $id3 = $nouvelleId();
    ShopifyPaiements::session($b, $corps($id3, '5000'));
    $s3 = ShopifySession::where('shopify_id', $id3)->first();
    $tx3 = Transaction::create(['user_id' => $api->user_id, 'payment_link_id' => $s3->payment_link_id, 'api_app_id' => $api->id, 'amount' => 5000, 'status' => 'pending', 'env' => 'sandbox', 'type' => 'payment']);
    echo '3. pas encore : '.ShopifyPaiements::suivre($s3, 'essai').' · client revenu et attend : '.ShopifyPaiements::suivre($s3, 'retour', true)."\n";
    $tx3->forceFill(['status' => 'failed'])->save();
    echo '   échec : '.ShopifyPaiements::suivre($s3, 'essai').' · lien actif = '.$oui($s3->paymentLink->refresh()->active)."\n";

    // 4. Remboursements : la règle (part créditée, au prorata, moins les frais de retrait pris par le lien).
    echo '4. part créditée : 10 000 payés / 9 600 crédités → complet '.ShopifyPaiements::part(10000, 10000, 9600).' F, partiel 2 500 → '.ShopifyPaiements::part(2500, 10000, 9600)." F\n";
    $taux = 0.034;
    echo '   frais de retrait à 3,4 % : le client reçoit '.(9600 - RetraitsArgent::frais(9600, $taux)).' F (frais '.RetraitsArgent::frais(9600, $taux).' F)'."\n";
    $remb = fn ($id, $montant, $paiement) => ['id' => $id, 'gid' => 'gid://shopify/RefundSession/'.$id, 'payment_id' => $paiement, 'amount' => (string) $montant, 'currency' => 'XOF', 'test' => true];
    $r1 = $nouvelleId();
    [$cr] = ShopifyPaiements::remboursement($b, $remb($r1, '2500.00', $id1));
    $rs1 = ShopifySession::where('shopify_id', $r1)->first();
    $l1 = LienRetrait::find($rs1->lien_retrait_id);
    echo '   partiel 2 500 : '.$cr.' · '.$rs1->statut.' · lien de retrait '.($l1 ? $l1->moyen.' '.(int) $l1->montant.' F '.$l1->env.' à '.$l1->email : 'AUCUN').' · e-mail parti = '.$oui(Mail::sent(\App\Mail\LienRetraitMail::class)->count() === 1)."\n";
    [$cr2] = ShopifyPaiements::remboursement($b, $remb($r1, '2500.00', $id1));
    echo '   même session : '.$cr2.' · un seul lien = '.$oui(LienRetrait::where('external_ref', 'shopify:'.$r1)->count() === 1)."\n";
    $r2 = $nouvelleId();
    ShopifyPaiements::remboursement($b, $remb($r2, '8000.00', $id1));
    echo '   8 000 de plus (dépasse 10 000) : '.ShopifySession::where('shopify_id', $r2)->value('statut').' · '.ShopifySession::where('shopify_id', $r2)->value('erreur')."\n";
    $r3 = $nouvelleId();
    ShopifyPaiements::remboursement($b, $remb($r3, '100.00', $id1));
    echo '   100 F : '.ShopifySession::where('shopify_id', $r3)->value('statut').' · '.ShopifySession::where('shopify_id', $r3)->value('erreur')."\n";
    $r4 = $nouvelleId();
    ShopifyPaiements::remboursement($b, $remb($r4, '5000.00', $id3));
    echo '   paiement non abouti : '.ShopifySession::where('shopify_id', $r4)->value('statut').' · '.ShopifySession::where('shopify_id', $r4)->value('erreur')."\n";

    // 5. Suivi du remboursement : retrait fait → résolu ; annulé → rejeté.
    echo '5. lien ouvert : '.ShopifyPaiements::suivreRemboursement($rs1->refresh())."\n";
    $l1->forceFill(['statut' => 'paye'])->save();
    echo '   retrait fait : '.ShopifyPaiements::suivreRemboursement($rs1->refresh())."\n";
    $r5 = $nouvelleId();
    ShopifyPaiements::remboursement($b, $remb($r5, '1000.00', $id1));
    $rs5 = ShopifySession::where('shopify_id', $r5)->first();
    LienRetrait::whereKey($rs5->lien_retrait_id)->update(['statut' => 'annule']);
    echo '   lien annulé : '.ShopifyPaiements::suivreRemboursement($rs5)."\n";

    // 6. mTLS : le vrai certificat client de Shopify passe, un faux non, rien non plus.
    config(['services.shopify_paiements.mtls' => true]);
    $vrai = file_get_contents('/tmp/shopify-feuille.pem');
    $faux = file_get_contents('/tmp/faux.pem'); // auto-signé, au nom de Shopify (fabriqué par openssl req)
    $req = fn ($srv) => Request::create('/x', 'POST', [], [], [], $srv);
    // runningInConsole : l'exception « essais » ne vaut que si mtls === false ; ici il est vrai.
    echo '6. mTLS vrai certificat Shopify : '.$oui(ShopifyPaiements::mtls($req(['SSL_CLIENT_CERT' => $vrai])))."\n";
    echo '   faux certificat au même nom : '.$oui(ShopifyPaiements::mtls($req(['SSL_CLIENT_CERT' => $faux])))."\n";
    echo '   sans certificat : '.$oui(ShopifyPaiements::mtls($req([])))."\n";
    echo '   vérifié par le serveur web (SUCCESS + émetteur Shopify) : '.$oui(ShopifyPaiements::mtls($req(['SSL_CLIENT_VERIFY' => 'SUCCESS', 'SSL_CLIENT_I_DN' => 'CN=Shopify Payments Platform Production mTLS CA,O=Shopify'])))."\n";

    // 7. Par HTTP (routes, hors CSRF, JSON) : sans certificat refusé ; avec, la session.
    $http = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $appel = function ($uri, $corps, $srv = []) use ($http, $domaine) {
        $r = Request::create($uri, 'POST', [], [], [], $srv + ['CONTENT_TYPE' => 'application/json', 'HTTP_SHOPIFY_SHOP_DOMAIN' => $domaine, 'HTTP_ACCEPT' => 'application/json'], json_encode($corps));

        return $http->handle($r);
    };
    $rep = $appel('/shopify/paiements/session', $corps($nouvelleId(), '3000'));
    echo '7. HTTP sans certificat : '.$rep->getStatusCode()."\n";
    $rep = $appel('/shopify/paiements/session', $corps($nouvelleId(), '3000'), ['SSL_CLIENT_CERT' => $vrai]);
    echo '   HTTP avec le certificat de Shopify : '.$rep->getStatusCode().' '.$rep->getContent()."\n";
    $rep = $appel('/shopify/paiements/remboursement', $remb($nouvelleId(), '1000', $id1), ['SSL_CLIENT_CERT' => $vrai]);
    echo '   HTTP remboursement : '.$rep->getStatusCode()."\n";

    // 8. Payé avec un compte Tchin : remboursé sur ce compte (frais = tarif « transfert vers un autre compte Tchin »).
    \Illuminate\Support\Facades\Notification::fake();
    [$marchandDemo, $clientDemo] = [\App\Models\User::find(133), \App\Models\User::find(134)];
    $marchandDemo->forceFill(['kyc_status' => 'approved'])->save();
    \App\Models\CountryBalance::updateOrCreate(['user_id' => 133, 'country' => 'TG'], ['balance' => 50000]);
    $avantClient = (int) \App\Models\CountryBalance::where('user_id', 134)->where('country', 'TG')->value('balance');
    $bDemo = ShopifyBoutique::create(['domaine' => 'essai-demo.myshopify.com', 'sorte' => 'paiements', 'client_id' => str_repeat('b', 32), 'user_id' => 133,
        'jeton_acces' => 'jeton-essai', 'nom' => 'Boutique démo', 'mode' => 'test', 'installee_le' => now()]);
    $txT = Transaction::create(['user_id' => 133, 'amount' => 8000, 'fee' => 0, 'net' => 8000, 'status' => 'completed', 'env' => 'live', 'type' => 'payment', 'method' => 'tchin', 'country' => 'TG', 'provider_token' => 'tch_essai_rembourse']);
    Transaction::create(['user_id' => 134, 'amount' => 8000, 'fee' => 0, 'net' => 8000, 'status' => 'completed', 'env' => 'live', 'type' => 'transfer_out', 'method' => 'user-transfer', 'country' => 'TG', 'provider_token' => 'tch_essai_rembourse_out']);
    echo '8. client retrouvé : #'.(ShopifyPaiements::payeurTchin($txT)?->id ?? 'AUCUN').' · tarif entre comptes (base) : '.\App\Support\Tarifs::transfertComptes()." %\n";
    $rT = ShopifySession::create(['shopify_boutique_id' => $bDemo->id, 'sorte' => 'remboursement', 'shopify_id' => $nouvelleId(), 'gid' => 'gid://shopify/RefundSession/t1', 'montant' => 3000, 'test' => false, 'statut' => 'ouverte']);
    echo '   remboursement 3 000 sur compte Tchin : '.ShopifyPaiements::rembourserCompte($rT, $txT, 3000);
    $apresClient = (int) \App\Models\CountryBalance::where('user_id', 134)->where('country', 'TG')->value('balance');
    echo ' · le client a reçu '.($apresClient - $avantClient).' F · solde marchand '.(int) \App\Models\CountryBalance::where('user_id', 133)->where('country', 'TG')->value('balance')." F\n";
    echo '   même remboursement rejoué : un seul envoi = '.$oui(\App\Models\EnvoiCompte::where('cle', 'shopify_'.sha1($rT->shopify_id))->count() === 1 && ShopifyPaiements::rembourserCompte($rT, $txT, 3000) && \App\Models\EnvoiCompte::where('cle', 'shopify_'.sha1($rT->shopify_id))->count() === 1)."\n";
    $rTest = ShopifySession::create(['shopify_boutique_id' => $bDemo->id, 'sorte' => 'remboursement', 'shopify_id' => $nouvelleId(), 'gid' => 'gid://shopify/RefundSession/t2', 'montant' => 1000, 'test' => true, 'statut' => 'ouverte']);
    echo '   en mode test : '.ShopifyPaiements::rembourserCompte($rTest, $txT, 1000).' (rien ne bouge)'."\n";

    echo "Appels à Shopify :\n";
    foreach (array_count_values($appels) as $a => $k) {
        echo '   '.$a.' × '.$k."\n";
    }
} finally {
    DB::rollBack();
    echo 'Tout est annulé (rollback) : boutique d\'essai présente = '.(ShopifyBoutique::where('domaine', $domaine)->exists() ? 'OUI' : 'non')."\n";
}
