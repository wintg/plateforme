<?php
/**
 * Essai (4 nov. 2026) : les feuilles Shopify de la page API (JSON : régler, délier, relier, demander), « Shopify » dans
 * les transactions et pour Letou, les remboursements par le même moyen que le paiement (mode test). Shopify, Telegram
 * et les mails sont simulés (sauf la vérification d'existence d'une boutique) ; tout est annulé à la fin.
 *   sudo -u admin php /tmp/essai_feuilles.php
 */
require '/home/admin/domains/tchin.tech/tchin_app/vendor/autoload.php';
$app = require '/home/admin/domains/tchin.tech/tchin_app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\ApiApp;
use App\Models\LienRetrait;
use App\Models\ShopifyBoutique;
use App\Models\ShopifySession;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ShopifyPaiements;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
$appel = function (User $u, string $uri, array $corps) use ($http) {
    auth()->login($u);
    $r = Illuminate\Http\Request::create($uri, 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], json_encode($corps));
    $r->setLaravelSession($s = app('session')->driver());
    $s->start();
    $r->headers->set('X-CSRF-TOKEN', $s->token());
    $rep = $http->handle($r);
    $j = json_decode($rep->getContent(), true) ?: [];

    return $rep->getStatusCode().' '.($j['message'] ?? substr($rep->getContent(), 0, 80));
};
$oui = fn ($v) => $v ? 'oui' : 'NON';

// La vérification d'existence, pour de vrai (avant de simuler le reste).
$existe = (new ReflectionMethod(App\Http\Controllers\ShopifyController::class, 'boutiqueExiste'));
echo '0. existe chez Shopify : tchin-boutique-test = '.$oui($existe->invoke(null, 'tchin-boutique-test.myshopify.com')).', ma.myshopify.com = '.$oui($existe->invoke(null, 'ma.myshopify.com'))."\n";

DB::beginTransaction();
try {
    Mail::fake();
    Http::fake(fn () => Http::response(['data' => [
        'paymentSessionResolve' => ['userErrors' => []], 'refundSessionResolve' => ['refundSession' => ['id' => 'x'], 'userErrors' => []],
        'refundSessionReject' => ['refundSession' => ['id' => 'x'], 'userErrors' => []],
    ]]));
    $api = ApiApp::find(117);
    $u = $api->user;
    $u->forceFill(['kyc_status' => 'approved'])->save();

    // 1. Régler, délier, relier (JSON).
    $b = ShopifyBoutique::create(['domaine' => 'essai-feuilles.myshopify.com', 'sorte' => 'attente', 'user_id' => $u->id, 'api_app_id' => $api->id,
        'jeton_acces' => 'jeton-essai', 'nom' => 'Boutique feuilles', 'mode' => 'test', 'installee_le' => now()]);
    echo '1. régler : '.$appel($u, '/shopify/'.$b->id.'/reglages', ['app' => $api->id, 'mode' => 'live', 'nom_moyen' => 'Tchin Pay', 'relance' => 0, 'annuler' => 72]);
    $b->refresh();
    echo ' · enregistré : '.$b->mode.', « '.$b->nom_moyen.' », rappel '.($b->relance ? 'oui' : 'non').', '.$b->annuler_apres." h\n";
    echo '   régler la boutique d’un autre : '.$appel(User::find(133), '/shopify/'.$b->id.'/reglages', ['app' => $api->id, 'mode' => 'test', 'nom_moyen' => 'x', 'relance' => 1, 'annuler' => 48])."\n";
    echo '   délier : '.$appel($u, '/shopify/'.$b->id.'/retirer', []).' · reliée = '.$oui($b->refresh()->user_id)."\n";
    $b->forceFill(['liaison' => str_repeat('L', 48), 'liaison_expire' => now()->addHour()])->save();
    echo '   relier : '.$appel($u, '/shopify/relier', ['jeton' => str_repeat('L', 48), 'app' => $api->id]).' · reliée = '.$oui($b->refresh()->user_id)."\n";
    echo '   relier encore (jeton usé) : '.$appel($u, '/shopify/relier', ['jeton' => str_repeat('L', 48), 'app' => $api->id])."\n";
    echo '2. demander une boutique qui n’existe pas : '.$appel($u, '/shopify/demande', ['domaine' => 'ma.myshopify.com', 'app' => $api->id])."\n";
    echo '   /shopify : '.$http->handle(tap(Illuminate\Http\Request::create('/shopify?relier='.str_repeat('Z', 48), 'GET'), fn ($r) => auth()->login($u)))->headers->get('Location')."\n";

    // 3. « Shopify » dans les transactions et pour Letou.
    $tx = Transaction::with('paymentLink')->find(3415);
    $aff = App\Support\AffichageTransaction::pour($tx);
    echo '3. transaction #3415 : « '.$aff['titre'].' » · canal '.($aff['canal'] ?? 'AUCUN').' · pastille '.basename((string) $aff['pastille']).' · détail Canal = '.($aff['detail']['Canal'] ?? '-')."\n";
    $l = App\Services\ReleveTransactions::liste(User::find(147), ['canal' => 'shopify', 'mode' => 'tous']);
    echo '   Letou, mes_transactions canal=shopify (compte Démo) : '.$l['totaux']['operations'].' opération(s), 1re : '.($l['transactions'][0]['operation'] ?? '-').' / canal '.($l['transactions'][0]['canal'] ?? '-')."\n";

    // 4. Remboursement par le même moyen (mode test).
    $bp = ShopifyBoutique::create(['domaine' => 'essai-remb.myshopify.com', 'sorte' => 'paiements', 'client_id' => str_repeat('b', 32), 'user_id' => $u->id,
        'api_app_id' => $api->id, 'jeton_acces' => 'jeton-essai', 'nom' => 'Boutique remb', 'mode' => 'test', 'installee_le' => now()]);
    $n = 0;
    $cas = function (array $txx) use ($bp, $api, $u, &$n) {
        $n++;
        $lien = $u->paymentLinks()->create(['api_app_id' => $api->id, 'token' => 'essairemb'.$n.bin2hex(random_bytes(3)), 'title' => 'Commande essai', 'amount' => 10000, 'is_fixed' => true, 'env' => 'sandbox', 'active' => true, 'kind' => 'shopify']);
        $t = Transaction::create($txx + ['user_id' => $u->id, 'payment_link_id' => $lien->id, 'api_app_id' => $api->id, 'amount' => 10000, 'fee' => 400, 'net' => 9600, 'status' => 'completed', 'env' => 'sandbox', 'type' => 'payment', 'country' => 'TG']);
        $p = ShopifySession::create(['shopify_boutique_id' => $bp->id, 'sorte' => 'paiement', 'shopify_id' => 'p'.$n, 'gid' => 'gid://shopify/PaymentSession/p'.$n, 'montant' => 10000, 'test' => true, 'payment_link_id' => $lien->id, 'email' => 'client@exemple.test', 'statut' => 'resolue']);
        $r = ShopifySession::create(['shopify_boutique_id' => $bp->id, 'sorte' => 'remboursement', 'shopify_id' => 'r'.$n, 'gid' => 'gid://shopify/RefundSession/r'.$n, 'paiement_id' => 'p'.$n, 'montant' => 5000, 'test' => true, 'statut' => 'ouverte']);

        return [$t, $r];
    };
    [$t, $r] = $cas(['method' => 't-money-togo', 'method_name' => 'Yas (T-Money)', 'customer_phone' => '90000001']);
    echo '4. payé en Mobile Money (numéro connu) : moyen '.ShopifyPaiements::moyenRemboursement($t).' → '.ShopifyPaiements::rembourser($r).' · rendu '.$r->refresh()->rembourse." F\n";
    [$t, $r] = $cas(['method' => 't-money-togo', 'method_name' => 'Yas (T-Money)', 'customer_phone' => null]);
    $res = ShopifyPaiements::rembourser($r);
    $lr = LienRetrait::find($r->refresh()->lien_retrait_id);
    echo '   Mobile Money, numéro inconnu : '.$res.' · lien '.($lr ? $lr->moyen.' '.$lr->pays.' '.(int) $lr->montant.' F' : 'AUCUN')."\n";
    [$t, $r] = $cas(['method' => 'crypto-usdt', 'method_name' => 'USDT (TRC-20)', 'crypto_devise' => 'USDT', 'crypto_montant' => 16.4]);
    $res = ShopifyPaiements::rembourser($r);
    $lr = LienRetrait::find($r->refresh()->lien_retrait_id);
    echo '   payé en USDT (16,4 crédités) : moyen '.ShopifyPaiements::moyenRemboursement($t).' → '.$res.' · lien '.($lr ? $lr->moyen.' '.$lr->devise.' '.rtrim(rtrim(number_format((float) $lr->montant, 6, ',', ''), '0'), ',') : 'AUCUN')."\n";
    [$t, $r] = $cas(['method' => 'tchin', 'method_name' => 'Compte Tchin']);
    echo '   payé avec un compte Tchin : moyen '.ShopifyPaiements::moyenRemboursement($t).' → '.ShopifyPaiements::rembourser($r)."\n";
} finally {
    DB::rollBack();
    echo 'Tout est annulé (rollback) : boutiques d’essai présentes = '.(ShopifyBoutique::whereIn('domaine', ['essai-feuilles.myshopify.com', 'essai-remb.myshopify.com'])->exists() ? 'OUI' : 'non')."\n";
}
