<?php
/**
 * Essai du suivi Shopify (4 nov. 2026) : relances par e-mail, annulation des commandes jamais payées, commande payée
 * après son annulation, demande d'app. Shopify est simulé (Http::fake), aucun e-mail ne part (Mail::fake), et TOUT
 * est annulé à la fin (transaction de base de données) : rien ne reste.
 *   sudo -u admin php /tmp/essai_suivi.php
 */
require '/home/admin/domains/tchin.tech/tchin_app/vendor/autoload.php';
$app = require '/home/admin/domains/tchin.tech/tchin_app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Mail\ShopifyRappel;
use App\Models\ApiApp;
use App\Models\ShopifyBoutique;
use App\Models\ShopifyCommande;
use App\Models\Transaction;
use App\Services\Shopify;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

$domaine = 'essai-suivi.myshopify.com';
$ok = fn ($v) => $v ? 'oui' : 'NON';

DB::beginTransaction();
try {
    Mail::fake();
    $api = ApiApp::find(117);
    $b = ShopifyBoutique::create(['domaine' => $domaine, 'sorte' => 'attente', 'user_id' => $api->user_id, 'api_app_id' => $api->id,
        'jeton_acces' => 'jeton-essai', 'nom' => 'Boutique essai', 'devise' => 'XOF', 'developpement' => true, 'mode' => 'test',
        'installee_le' => now(), 'relance' => true, 'annuler_apres' => 48]);

    // Shopify simulé : une commande par numéro, son état change avec les mutations.
    $etats = [];
    $email = 'client@exemple.test';
    $appels = [];
    Http::fake(function ($req) use (&$etats, &$email, &$appels) {
        $d = $req->data();
        $q = (string) ($d['query'] ?? '');
        $v = (array) ($d['variables'] ?? []);
        $id = (int) preg_replace('/\D/', '', (string) ($v['id'] ?? $v['input']['id'] ?? '0'));
        $etats[$id] ??= ['cancelledAt' => null, 'displayFinancialStatus' => 'PENDING'];
        if (str_contains($q, 'orderCancel')) {
            $appels[] = 'orderCancel '.$id.' « '.$v['note'].' »';
            $etats[$id]['cancelledAt'] = now()->toIso8601String();

            return Http::response(['data' => ['orderCancel' => ['job' => ['id' => 'gid://shopify/Job/1'], 'orderCancelUserErrors' => []]]]);
        }
        if (str_contains($q, 'tagsAdd')) {
            $appels[] = 'tagsAdd '.$id.' '.json_encode($v['tags'], JSON_UNESCAPED_UNICODE);

            return Http::response(['data' => ['tagsAdd' => ['userErrors' => []]]]);
        }
        if (str_contains($q, 'orderMarkAsPaid')) {
            $appels[] = 'orderMarkAsPaid '.$id;
            $etats[$id]['displayFinancialStatus'] = 'PAID';

            return Http::response(['data' => ['orderMarkAsPaid' => ['order' => ['displayFinancialStatus' => 'PAID'], 'userErrors' => []]]]);
        }
        if (str_contains($q, '{ email }')) {
            // Sans l'accord « Email » de Shopify, la requête est refusée.
            return $email ? Http::response(['data' => ['order' => ['email' => $email]]]) : Http::response(['errors' => [['message' => 'Access denied for email field.']]]);
        }

        return Http::response(['data' => ['order' => array_merge([
            'legacyResourceId' => (string) $id, 'name' => '#'.$id, 'test' => true, 'paymentGatewayNames' => ['Tchin'],
            'totalOutstandingSet' => ['shopMoney' => ['amount' => '12500.0', 'currencyCode' => 'XOF']],
        ], $etats[$id])]]);
    });

    $nouvelle = function (int $id, int $heures) use ($b) {
        $c = Shopify::preparer($b, $id);
        if (is_string($c)) {
            throw new RuntimeException($c);
        }
        $c->forceFill(['created_at' => now()->subHours($heures)])->save();

        return $c->refresh();
    };

    // 1. Relance avec e-mail.
    $c = $nouvelle(3001, 1);
    echo '1. relance : '.Shopify::relancer($c).' · relances='.$c->refresh()->relances."\n";
    Mail::assertSent(ShopifyRappel::class, fn ($m) => $m->hasTo('client@exemple.test') && $m->commande->id === $c->id);
    $m = new ShopifyRappel($c, Shopify::limite($c), false);
    file_put_contents('/tmp/shopify-rappel.html', $m->render());
    echo '   e-mail : « '.$m->envelope()->subject.' » (aperçu : /tmp/shopify-rappel.html)'."\n";

    // 2. Sans le champ « Email » : la relance compte, rien ne part.
    $email = null;
    $c2 = $nouvelle(3002, 1);
    echo '2. sans e-mail : '.Shopify::relancer($c2).' · relances='.$c2->refresh()->relances."\n";
    $email = 'client@exemple.test';

    // 3. Relances coupées par le marchand.
    $b->forceFill(['relance' => false])->save();
    echo '3. relances coupées : '.Shopify::relancer($c->refresh())."\n";
    $b->forceFill(['relance' => true])->save();

    // 4. Réglée autrement chez Shopify : la ligne est close, le lien fermé.
    $c4 = $nouvelle(3004, 2);
    $etats[3004]['displayFinancialStatus'] = 'PAID';
    echo '4. réglée ailleurs : '.Shopify::relancer($c4).' · statut='.$c4->refresh()->statut.' · lien actif='.$ok($c4->paymentLink->active)."\n";

    // 5. Annulation après 48 h.
    $c5 = $nouvelle(3005, 49);
    echo '5. limite : '.Shopify::limite($c5)->format('d/m H:i').' (passée : '.$ok(Shopify::limite($c5)->isPast()).')'."\n";
    echo '   annulation : '.Shopify::annuler($c5).' · statut='.$c5->refresh()->statut.' · lien actif='.$ok($c5->paymentLink->active).' · annulée le '.$c5->annulee_le."\n";

    // 6. Paiement Mobile Money en cours : on attend.
    $c6 = $nouvelle(3006, 49);
    Transaction::create(['user_id' => $api->user_id, 'payment_link_id' => $c6->payment_link_id, 'api_app_id' => $api->id, 'amount' => 12500, 'status' => 'pending', 'env' => 'sandbox', 'type' => 'payment']);
    echo '6. paiement en cours : '.Shopify::annuler($c6).' · statut='.$c6->refresh()->statut.' · lien actif='.$ok($c6->paymentLink->active)."\n";

    // 7. Payée juste avant l'annulation : marquée payée, pas annulée.
    $c7 = $nouvelle(3007, 49);
    Transaction::create(['user_id' => $api->user_id, 'payment_link_id' => $c7->payment_link_id, 'api_app_id' => $api->id, 'amount' => 12500, 'status' => 'completed', 'env' => 'sandbox', 'type' => 'payment']);
    echo '7. payée au dernier moment : '.Shopify::annuler($c7).' · statut='.$c7->refresh()->statut."\n";

    // 8. Payée après l'annulation : étiquette et message pour le marchand.
    Transaction::create(['user_id' => $api->user_id, 'payment_link_id' => $c5->payment_link_id, 'api_app_id' => $api->id, 'amount' => 12500, 'status' => 'completed', 'env' => 'sandbox', 'type' => 'payment']);
    echo '8. payée après annulation : '.Shopify::synchroniser($c5->refresh(), 'essai').' · erreur='.$c5->refresh()->erreur."\n";

    // 9. La tâche planifiée entière (les commandes de l'essai seulement sont concernées dans cette transaction).
    $c9 = $nouvelle(3009, 25);
    \Illuminate\Support\Facades\Artisan::call('shopify:suivi');
    echo '9. shopify:suivi : '.trim(str_replace("\n", ' | ', \Illuminate\Support\Facades\Artisan::output())).' · relances de 3009='.$c9->refresh()->relances."\n";

    echo "Appels à Shopify :\n";
    foreach ($appels as $a) {
        echo '   '.$a."\n";
    }
    echo 'E-mails préparés : '.count(Mail::sent(ShopifyRappel::class))."\n";
} finally {
    DB::rollBack();
    echo 'Tout est annulé (rollback) : boutique d\'essai présente = '.(ShopifyBoutique::where('domaine', $domaine)->exists() ? 'OUI' : 'non')."\n";
}
