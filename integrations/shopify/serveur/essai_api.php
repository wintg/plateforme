<?php
/**
 * Essai (4 nov. 2026) : créer un paiement par l'API (mode test, application Démo #117) comme un client ordinaire et
 * comme l'extension WordPress ; le genre du lien. Les clés sont lues en base et jamais affichées ; tout est annulé.
 *   sudo -u admin php /tmp/essai_api.php
 */
require '/home/admin/domains/tchin.tech/tchin_app/vendor/autoload.php';
$app = require '/home/admin/domains/tchin.tech/tchin_app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
$api = App\Models\ApiApp::find(117);
DB::beginTransaction();
try {
    foreach (['client ordinaire' => 'curl/8.0', 'extension (commande)' => 'TchinWooCommerce/1.1.1; https://boutique.tg/'] as $nom => $agent) {
        $r = Illuminate\Http\Request::create('/api/v1/payments', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_USER_AGENT' => $agent,
            'HTTP_TCHIN_PUBLIC_KEY' => (string) $api->public_key, 'HTTP_TCHIN_PRIVATE_KEY' => (string) $api->secret_key,
        ], json_encode(['amount' => 2500, 'description' => 'Commande n° 77 · Boutique essai', 'env' => 'test']));
        $rep = $http->handle($r);
        $j = json_decode($rep->getContent(), true) ?: [];
        $lien = isset($j['token']) ? App\Models\PaymentLink::where('token', $j['token'])->first() : null;
        echo $nom.' : '.$rep->getStatusCode().' · lien créé = '.($lien ? 'oui, genre « '.$lien->kind.' »' : 'NON ('.($j['message'] ?? '?').')')."\n";
    }
} finally {
    DB::rollBack();
    echo "Tout est annulé (rollback).\n";
}
