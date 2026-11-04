<?php
/**
 * Essai (4 nov. 2026) : la demande d'app Shopify depuis la feuille de la page API (JSON), et le rythme des envois
 * groupés (Diffusion : file Laravel, 6 s entre deux mails). Telegram et les mails sont simulés ; tout est annulé.
 *   sudo -u admin php /tmp/essai_demande.php
 */
require '/home/admin/domains/tchin.tech/tchin_app/vendor/autoload.php';
$app = require '/home/admin/domains/tchin.tech/tchin_app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\ApiApp;
use App\Models\ShopifyDemande;
use App\Models\User;
use App\Services\Diffusion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

DB::beginTransaction();
try {
    Http::fake();
    Mail::fake();
    $api = ApiApp::find(117);
    $u = $api->user;
    $u->forceFill(['kyc_status' => 'approved'])->save();
    $http = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $demander = function (array $corps) use ($http, $u) {
        auth()->login($u);
        $r = Illuminate\Http\Request::create('/shopify/demande', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], json_encode($corps));
        $r->setLaravelSession($s = app('session')->driver());
        $s->start();
        $r->headers->set('X-CSRF-TOKEN', $s->token());
        $rep = $http->handle($r);

        return $rep->getStatusCode().' '.(json_decode($rep->getContent(), true)['message'] ?? $rep->getContent());
    };
    echo '1. bonne demande : '.$demander(['domaine' => 'https://Essai-Demande.myshopify.com/', 'app' => $api->id])."\n";
    $d = ShopifyDemande::where('user_id', $u->id)->where('domaine', 'essai-demande.myshopify.com')->first();
    echo '   enregistrée : '.($d ? $d->statut.', application #'.$d->api_app_id : 'NON').' · Telegram prévenu = '.(count(Http::recorded()) ? 'oui' : 'NON')."\n";
    echo '2. mauvaise adresse : '.$demander(['domaine' => 'maboutique.com', 'app' => $api->id])."\n";
    echo '3. application d’un autre : '.$demander(['domaine' => 'essai-demande.myshopify.com', 'app' => 1])."\n";

    // Le rythme : 5 mails mis en file, espacés de 6 s, sans attendre.
    $debut = microtime(true);
    $cibles = User::whereIn('id', [133, 134, 147])->get();
    [$n] = (new Diffusion)->envoyer($cibles->concat($cibles)->take(5), fn (User $x) => new \App\Mail\BonWeekEnd($x));
    $delais = [];
    Mail::assertQueued(\App\Mail\BonWeekEnd::class, function ($m) use (&$delais) {
        $delais[] = $m->delay instanceof \DateTimeInterface ? $m->delay->getTimestamp() : (int) $m->delay;

        return true;
    });
    sort($delais);
    $ecarts = [];
    for ($i = 1; $i < count($delais); $i++) {
        $ecarts[] = $delais[$i] - $delais[$i - 1];
    }
    echo '4. Diffusion : '.$n.' mails mis en file en '.round(microtime(true) - $debut, 2).' s, écarts '.implode(', ', $ecarts)." s\n";
    \Illuminate\Support\Facades\Cache::forget('diffusion_prochain');
} finally {
    DB::rollBack();
    echo 'Tout est annulé (rollback) : demande présente = '.(ShopifyDemande::where('domaine', 'essai-demande.myshopify.com')->exists() ? 'OUI' : 'non')."\n";
}
