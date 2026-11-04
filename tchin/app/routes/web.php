<?php

use App\Http\Controllers\Admin\AdminUserController as AdminAdminUserController;
use App\Http\Controllers\Admin\ApiAppController as AdminApiAppController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\ClientController as AdminClientController;
use App\Http\Controllers\Admin\DiffusionController as AdminDiffusionController;
use App\Http\Controllers\Admin\EnvoiController as AdminEnvoiController;
use App\Http\Controllers\Admin\LinkController as AdminLinkController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\IdentityController;
use App\Http\Controllers\Admin\KycReviewController;
use App\Http\Controllers\Admin\MerchantController as AdminMerchantController;
use App\Http\Controllers\Admin\OperatorController as AdminOperatorController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TreasuryController as AdminTreasuryController;
use App\Http\Controllers\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Api\PublicApiController;
use App\Http\Controllers\Api\SubscriptionApiController;
use App\Http\Controllers\ApiAppController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\PartnerAuthController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\KycController;
use App\Http\Controllers\PaymentLinkController;
use App\Http\Controllers\EnvoiController;
use App\Http\Controllers\PaydunyaWebhookController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Wintg Académie (24 oct. 2026) : etude.wintg.group, servie par cette app (comptes Tchin)
|--------------------------------------------------------------------------
*/
Route::domain(config('tchin.academie_domaine', 'etude.wintg.group'))->group(function () {
    Route::get('/', [\App\Http\Controllers\AcademieController::class, 'accueil'])->name('academie');
    Route::get('/formation/{slug}', [\App\Http\Controllers\AcademieController::class, 'formation'])->where('slug', '[a-z0-9-]+')->name('academie.formation');
    Route::get('/formation/{slug}/lecon/{n}', [\App\Http\Controllers\AcademieController::class, 'lecon'])->where('slug', '[a-z0-9-]+')->whereNumber('n')->name('academie.lecon');
    Route::get('/formation/{slug}/quiz', [\App\Http\Controllers\AcademieController::class, 'quiz'])->where('slug', '[a-z0-9-]+')->name('academie.quiz');
    Route::get('/connexion/tchin', [\App\Http\Controllers\AcademieController::class, 'versTchin'])->name('academie.vers-tchin');
    Route::get('/connexion/retour', [\App\Http\Controllers\AcademieController::class, 'retour'])->name('academie.retour');
    Route::post('/connexion/code', [\App\Http\Controllers\AcademieController::class, 'code'])->middleware('throttle:10,1,academie.code')->name('academie.code');
    Route::post('/connexion/verifier', [\App\Http\Controllers\AcademieController::class, 'verifier'])->middleware('throttle:15,1,academie.verifier')->name('academie.verifier');
    Route::post('/deconnexion', [\App\Http\Controllers\AcademieController::class, 'deconnexion'])->name('academie.deconnexion');
    Route::fallback(fn () => abort(404));
});

/*
|--------------------------------------------------------------------------
| Sous-domaine doc.tchin.tech — Documentation
|--------------------------------------------------------------------------
*/
Route::domain('doc.tchin.tech')->group(function () {
    Route::get('/', fn () => view('doc.index'))->name('doc');
    Route::get('/fonctionnement', fn () => view('doc.fonctionnement'))->name('doc.fonctionnement');
    Route::get('/encaissement', fn () => view('doc.encaissement'))->name('doc.encaissement');
    Route::get('/paiement-direct', fn () => view('doc.paiement-direct'))->name('doc.direct');
    // La crypto (2 oct. 2026) : encaisser, et retirer depuis le solde crypto.
    Route::get('/crypto', fn () => view('doc.crypto'))->name('doc.crypto');
    Route::get('/retrait-crypto', fn () => view('doc.retrait-crypto'))->name('doc.retrait.crypto');
    Route::get('/retrait', fn () => view('doc.retrait'))->name('doc.retrait');
    Route::view('/abonnements', 'doc.abonnements')->name('doc.abonnements');
    Route::get('/solde', fn () => view('doc.solde'))->name('doc.solde');
    Route::get('/moyens', fn () => view('doc.methods'))->name('doc.methods');
    Route::get('/webhooks', fn () => view('doc.webhooks'))->name('doc.webhooks');
    Route::view('/kyc', 'doc.kyc')->name('doc.kyc');
    // Page Bubble retirée : l'adresse redirige vers le sommaire pour ne pas
    // casser les liens déjà partagés.
    Route::redirect('/bubble', '/', 301);
    Route::get('/erreurs', fn () => view('doc.errors'))->name('doc.errors');
});

/*
|--------------------------------------------------------------------------
| Sous-domaine demo.tchin.tech — Boutique de démonstration
|--------------------------------------------------------------------------
*/
// Le playground de l'API (3 nov. 2026), à la place de la boutique de démonstration (DemoController, plus routé).
Route::domain('demo.tchin.tech')->group(function () {
    Route::get('/', [\App\Http\Controllers\PlaygroundController::class, 'index'])->name('demo');
    Route::post('/envoyer', [\App\Http\Controllers\PlaygroundController::class, 'envoyer'])->middleware('throttle:40,1,pg.envoyer')->name('pg.envoyer');
    Route::get('/boite', [\App\Http\Controllers\PlaygroundController::class, 'boiteListe'])->middleware('throttle:90,1,pg.boite')->name('pg.boite');
    Route::post('/boite/vider', [\App\Http\Controllers\PlaygroundController::class, 'vider'])->middleware('throttle:10,1,pg.vider')->name('pg.vider');
    Route::post('/serveur', [\App\Http\Controllers\PlaygroundController::class, 'serveur'])->middleware('throttle:10,1,pg.serveur')->name('pg.serveur');
    Route::post('/application', [\App\Http\Controllers\PlaygroundController::class, 'choisir'])->middleware('throttle:20,1,pg.application')->name('pg.application');
    Route::post('/sortir', [\App\Http\Controllers\PlaygroundController::class, 'sortir'])->name('pg.sortir');
    // La connexion comme l'Académie : tchin.tech/sso d'abord (le compte déjà connecté revient seul), sinon le code par e-mail.
    Route::get('/connexion/tchin', [\App\Http\Controllers\PlaygroundController::class, 'versTchin'])->name('pg.vers-tchin');
    Route::get('/connexion/retour', [\App\Http\Controllers\PlaygroundController::class, 'retour'])->name('pg.retour');
    Route::post('/connexion/poser', [\App\Http\Controllers\PlaygroundController::class, 'poserTchin'])->middleware('throttle:10,1,pg.poser')->name('pg.poser');
    Route::post('/w/{boite}', [\App\Http\Controllers\PlaygroundController::class, 'recevoir'])->where('boite', '[a-z0-9]{24}')->middleware('throttle:600,1,pg.recevoir')->name('pg.recevoir');
});

/*
|--------------------------------------------------------------------------
| Public — Tchin
|--------------------------------------------------------------------------
*/

Route::get('/', fn () => view('pages.home'))->name('home');

/*
 * Les fiches de fonctionnalité ont été retirées du site le 24 sept. 2026, avec
 * le méga-menu qui y menait. Toutes leurs adresses — l'index comme les fiches —
 * renvoient à l'accueil : les liens déjà partagés ne tombent pas dans le vide.
 */
Route::permanentRedirect('/fonctionnalites', '/');
Route::permanentRedirect('/fonctionnalites/{module}', '/');
// Les liens du menu de l'en-tête (17 oct. 2026) : une page chacun, en attendant leur vrai contenu.
// La page Encaisser (28 oct. 2026) : sa vraie page, avant la page d attente des autres produits.
Route::get('/produits/decaisser', fn () => view('pages.decaisser'))->name('decaisser-produit');
Route::get('/produits/verification-identite', fn () => view('pages.verification-identite'))->name('verification-identite-produit');
Route::get('/produits/crypto', fn () => view('pages.encaisser-crypto'))->name('encaisser-crypto');
Route::get('/produits/abonnements', fn () => view('pages.abonnements'))->name('abonnements-produit');
Route::get('/produits/formulaire-de-paiement', fn () => view('pages.formulaire-de-paiement'))->name('formulaire-de-paiement');
Route::get('/produits/liens-de-paiement', fn () => view('pages.liens-de-paiement'))->name('liens-de-paiement');
Route::get('/produits/encaisser', fn () => view('pages.encaisser'))->name('encaisser');
Route::get('/produits/{page}', fn (string $page) => view('pages.bientot', ['l' => \App\Support\Menu::lien('produits', $page)]))
    ->whereIn('page', \App\Support\Menu::cles('produits'))->name('produit');
Route::get('/developpeurs/serveur-mcp', fn () => view('pages.serveur-mcp'))->name('serveur-mcp');
Route::get('/developpeurs/integration', fn () => view('pages.integration'))->name('integration');
Route::get('/developpeurs/{page}', fn (string $page) => view('pages.bientot', ['l' => \App\Support\Menu::lien('developpeurs', $page)]))
    ->whereIn('page', \App\Support\Menu::cles('developpeurs'))->name('developpeurs');
// La page de Letou, l'agent IA (24 oct. 2026).
Route::get('/agent-ia', fn () => view('pages.agent-ia'))->name('agent-ia');
// La lettre WhatsApp de Wintg, depuis le pied de page (17 oct. 2026) : numéros enregistrés chez Wintg.
Route::post('/lettre-whatsapp', function (\Illuminate\Http\Request $request) {
    if (trim((string) $request->input('site_web')) !== '') {
        return response()->json(['ok' => false, 'message' => 'Rechargez la page, puis réessayez.'], 422);
    }
    $r = \App\Support\LettreWintg::abonner((string) $request->input('indicatif'), (string) $request->input('numero'));

    return response()->json($r, $r['ok'] ? 200 : 422);
})->middleware('throttle:6,60,lettre-whatsapp')->name('lettre.whatsapp');
Route::view('/tarifs', 'pages.tarifs')->name('tarifs');

// L'écran client du paiement en caisse (20 oct. 2026) : tablette ou téléphone face au client, sans compte.
Route::get('/caisse', [\App\Http\Controllers\CaisseEcranController::class, 'page'])->name('caisse.ecran');
Route::post('/caisse/associer', [\App\Http\Controllers\CaisseEcranController::class, 'associer'])->middleware('throttle:10,1,caisse.associer')->name('caisse.ecran.associer');
Route::get('/caisse/ecran/etat', [\App\Http\Controllers\CaisseEcranController::class, 'etat'])->middleware('throttle:150,1,caisse.ecran.etat')->name('caisse.ecran.etat');
Route::get('/caisse/ecran/suivi', [\App\Http\Controllers\CaisseEcranController::class, 'suivi'])->middleware('throttle:300,1,caisse.ecran.suivi')->name('caisse.ecran.suivi');
Route::post('/caisse/ecran/visage', [\App\Http\Controllers\CaisseEcranController::class, 'visage'])->middleware('throttle:30,1,caisse.ecran.visage')->name('caisse.ecran.visage');
Route::post('/caisse/ecran/pin', [\App\Http\Controllers\CaisseEcranController::class, 'pin'])->middleware('throttle:30,1,caisse.ecran.pin')->name('caisse.ecran.pin');
Route::post('/caisse/ecran/simuler', [\App\Http\Controllers\CaisseEcranController::class, 'simuler'])->middleware('throttle:30,1,caisse.ecran.simuler')->name('caisse.ecran.simuler');
Route::post('/caisse/ecran/oublier', [\App\Http\Controllers\CaisseEcranController::class, 'oublier'])->middleware('throttle:10,1,caisse.ecran.oublier')->name('caisse.ecran.oublier');
Route::view('/contact', 'pages.contact')->name('contact');
Route::view('/partenaires', 'pages.partenaires')->name('partenaires');
// La FAQ est retirée (22 sept. 2026) : ses anciens liens mènent à la page
// Contact. Le nom de route reste, pour qu'aucun lien oublié ne casse.
Route::permanentRedirect('/faq', '/contact')->name('faq');
Route::view('/legal', 'pages.legal')->name('legal');
Route::get('/legal/pdf', [\App\Http\Controllers\LegalPdfController::class, 'telecharger'])->middleware('throttle:20,1,legal-pdf')->name('legal.pdf');
// Le programme d'affiliation et le plan du site (23 oct. 2026), liés depuis le pied de page.
Route::view('/affiliation', 'pages.affiliation')->name('affiliation');
// Les trophées (3 nov. 2026) : la Pile d'argent et la Pile d'or, et leurs lauréats ; liée depuis le pied de page.
Route::view('/trophees', 'pages.trophees')->name('trophees');
Route::view('/plan-du-site', 'pages.plan')->name('plan');
// Après la suppression d'un compte (Paramètres) : un mot d'au revoir, une seule fois.
Route::get('/au-revoir', function () {
    return session('compte_supprime') ? view('pages.compte-supprime') : redirect('/');
})->name('compte.supprime');

/* ---------- SEO : sitemap + robots ---------- */
Route::get('/sitemap.xml', function () {
    $base = rtrim(config('tchin.url', 'https://tchin.tech'), '/');
    $docs = config('tchin.docs_url', 'https://doc.wintg.group');
    $pages = [
        [$base.'/', '1.0', 'weekly'],
        [$base.'/partenaires', '0.6', 'monthly'],
    ];

    $pages = array_merge($pages, [
        [$base.'/tarifs', '0.8', 'monthly'],
        [$base.'/contact', '0.6', 'monthly'],
        [$base.'/legal', '0.3', 'yearly'],
        [$base.'/affiliation', '0.6', 'monthly'],
        [$base.'/trophees', '0.5', 'monthly'],
        [$base.'/plan-du-site', '0.2', 'yearly'],
        [$docs.'/', '0.7', 'monthly'],
        [$docs.'/fonctionnement', '0.7', 'monthly'],
        [$docs.'/encaissement', '0.6', 'monthly'],
        [$docs.'/retrait', '0.6', 'monthly'],
        [$docs.'/crypto', '0.6', 'monthly'],
        [$docs.'/retrait-crypto', '0.5', 'monthly'],
        [$docs.'/webhooks', '0.5', 'monthly'],
    ]);
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    foreach ($pages as [$loc, $prio, $freq]) {
        $xml .= "  <url><loc>{$loc}</loc><changefreq>{$freq}</changefreq><priority>{$prio}</priority></url>\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');

Route::get('/robots.txt', function () {
    $base = rtrim(config('tchin.url', 'https://tchin.tech'), '/');
    // Les assistants d'IA qui ouvrent un lien À LA DEMANDE d'un utilisateur (20 oct. 2026) : ils lisent les pages de
    // paiement pour l'aider à payer. Les moteurs de recherche n'y vont pas (et les pages sont en « noindex »).
    $prives = "Disallow: /wintg\nDisallow: /tableau-de-bord\nDisallow: /liens\nDisallow: /transactions\n"
        ."Disallow: /api\nDisallow: /verification\nDisallow: /compte\n";
    $ia = '';
    foreach (['Claude-User', 'ChatGPT-User', 'Perplexity-User', 'MistralAI-User', 'Gemini-User'] as $agent) {
        $ia .= "User-agent: {$agent}\n";
    }
    $txt = $ia."Allow: /pay/\nAllow: /llms.txt\n".$prives."\n"
        ."User-agent: *\n".$prives."Disallow: /pay/\nAllow: /\n\n"
        ."Sitemap: {$base}/sitemap.xml\n";

    return response($txt, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
});

/*
|--------------------------------------------------------------------------
| Authentification marchand (OTP par email)
|--------------------------------------------------------------------------
*/

// La vérification d'identité se fait au téléphone (28 sept. 2026) : l'ordinateur montre un
// code (Profil > KYC) qui ouvre ce lien — à usage unique, 10 minutes — et connecte le
// téléphone au bon compte (KycController::ouvrir). Il remplace l'ancien lien signé,
// réutilisable pendant 10 minutes.
Route::get('/k/{jeton}', [KycController::class, 'ouvrir'])->where('jeton', '[A-Za-z0-9]{24}')
    ->middleware('throttle:20,1,kyc.qr.ouvrir')->name('kyc.qr.ouvrir');

// La fenêtre de vérification d'identité de l'API (17 oct. 2026) : ouverte par js/tchin-kyc.js
// dans une iframe chez le marchand (ni session ni CSRF : bootstrap/app.php), ou sur le
// téléphone depuis notre code QR. L'identifiant kyc_… de la vérification ouvre la porte.
Route::get('/verifier/{jeton}', [\App\Http\Controllers\KycWidgetController::class, 'page'])->where('jeton', 'kyc_[A-Za-z0-9]{20,40}')
    ->middleware('throttle:60,1,kyc.api.page')->name('kyc.api.page');
Route::post('/verifier/{jeton}', [\App\Http\Controllers\KycWidgetController::class, 'envoyer'])->where('jeton', 'kyc_[A-Za-z0-9]{20,40}')
    ->middleware('throttle:10,1,kyc.api.envoyer')->name('kyc.api.envoyer');
Route::get('/verifier/{jeton}/etat', [\App\Http\Controllers\KycWidgetController::class, 'etat'])->where('jeton', 'kyc_[A-Za-z0-9]{20,40}')
    ->middleware('throttle:120,1,kyc.api.etat')->name('kyc.api.etat');

Route::post('/auth/otp/request', [OtpController::class, 'request'])->middleware('throttle:10,1')->name('otp.request');
Route::post('/auth/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:10,1')->name('otp.verify');
// La connexion à Tchin depuis WhatsApp (Flow chiffré, appelé par Meta) : voir WhatsAppFluxController.
Route::post('/whatsapp/flux', \App\Http\Controllers\WhatsAppFluxController::class)->middleware('throttle:120,1,whatsapp.flux')->name('whatsapp.flux');

// Webhook PayDunya (IPN) — appelé par PayDunya (externe), exempté de CSRF
// Envoi d'argent public : aucune authentification, aucun compte.
Route::get('/envoi', [EnvoiController::class, 'index'])->name('envoi');
// La santé des réseaux en direct (27 sept. 2026) : ce qui encaisse / verse, là, maintenant.
// Relue toutes les 30 s par les fenêtres (<x-reseaux-direct />) pour griser ce qui ne marche pas.
// Chaque limite « throttle » a SON compteur (3e paramètre = le nom de la route) : sans lui, Laravel
// compte toutes les routes d'un utilisateur ensemble, et les pages qui interrogent en boucle (état des
// réseaux, avis en direct) épuisaient la limite d'un retrait (6/min) — refusé en 429 (27 sept. 2026).
Route::get('/reseaux/etat', [\App\Http\Controllers\ReseauxController::class, 'etat'])->middleware('throttle:120,1,reseaux.etat')->name('reseaux.etat');
// La page de paiement d'un dépôt TRON, ouverte dans TronLink (sans session Tchin) : par le jeton du dépôt.
Route::get('/payer-crypto/{depot}', [\App\Http\Controllers\DepotCryptoController::class, 'payer'])->whereUuid('depot')->middleware('throttle:30,1,crypto.payer')->name('crypto.payer');
Route::get('/payer-crypto/{depot}/etat', [\App\Http\Controllers\DepotCryptoController::class, 'etatPublic'])->whereUuid('depot')->middleware('throttle:40,1,crypto.payer.etat')->name('crypto.payer.etat');
Route::post('/depot-crypto/{depot}/journal', [\App\Http\Controllers\DepotCryptoController::class, 'journal'])->whereUuid('depot')->middleware('throttle:60,1,crypto.journal')->name('crypto.journal');
// Solana dans Phantom (29 sept. 2026) : le message du virement, que le portefeuille signe.
Route::post('/payer-crypto/{depot}/message-sol', [\App\Http\Controllers\DepotCryptoController::class, 'messageSol'])->whereUuid('depot')->middleware('throttle:20,1,crypto.payer.sol')->name('crypto.payer.sol');
// Solana Pay, « transaction request » : le portefeuille demande la transaction à signer (sans session, sans jeton CSRF).
Route::match(['get', 'post', 'options'], '/solana-pay/{depot}', [\App\Http\Controllers\DepotCryptoController::class, 'solanaPay'])->whereUuid('depot')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->middleware('throttle:30,1,solana.pay')->name('solana.pay');
Route::post('/envoi', [EnvoiController::class, 'store'])->name('envoi.store');
Route::get('/envoi/{reference}', [EnvoiController::class, 'suivi'])->name('envoi.suivi');

Route::post('/api/paydunya/ipn', [PaydunyaWebhookController::class, 'ipn'])->name('paydunya.ipn');

// Page publique d'un lien de paiement (côté client)
// Le serveur MCP : payer dans une conversation avec une IA (ChatGPT, Claude…), 20 oct. 2026.
// L'espace MARCHAND (même porte) : le marchand gère son compte depuis son IA, après connexion OAuth (Tchin PIN).
Route::match(['get', 'post', 'delete', 'options'], '/mcp/marchand', \App\Http\Controllers\McpController::class)->middleware('throttle:300,1,mcp.marchand')->name('mcp.marchand');
Route::get('/.well-known/oauth-protected-resource/mcp/marchand', [\App\Http\Controllers\McpOAuthController::class, 'ressource']);
Route::get('/.well-known/oauth-protected-resource/mcp', [\App\Http\Controllers\McpOAuthController::class, 'ressource']);
Route::get('/.well-known/oauth-protected-resource', [\App\Http\Controllers\McpOAuthController::class, 'ressource']);
Route::get('/.well-known/oauth-authorization-server', [\App\Http\Controllers\McpOAuthController::class, 'serveur']);
Route::get('/.well-known/oauth-authorization-server/mcp/marchand', [\App\Http\Controllers\McpOAuthController::class, 'serveur']);
Route::options('/oauth/{chemin}', [\App\Http\Controllers\McpOAuthController::class, 'options'])->where('chemin', 'enregistrer|jeton|revoquer');
Route::post('/oauth/enregistrer', [\App\Http\Controllers\McpOAuthController::class, 'enregistrer'])->middleware('throttle:30,60,oauth.enregistrer')->name('oauth.enregistrer');
Route::get('/oauth/autoriser', [\App\Http\Controllers\McpOAuthController::class, 'autoriser'])->middleware(['notblocked', 'throttle:60,1,oauth.autoriser.page'])->name('oauth.autoriser');
Route::post('/oauth/autoriser', [\App\Http\Controllers\McpOAuthController::class, 'decider'])->middleware(['notblocked', 'throttle:20,1,oauth.autoriser'])->name('oauth.decider');
Route::post('/oauth/jeton', [\App\Http\Controllers\McpOAuthController::class, 'jeton'])->middleware('throttle:60,1,oauth.jeton')->name('oauth.jeton');
Route::post('/oauth/revoquer', [\App\Http\Controllers\McpOAuthController::class, 'revoquer'])->middleware('throttle:30,1,oauth.revoquer')->name('oauth.revoquer');
Route::post('/mcp-acces/couper', [\App\Http\Controllers\McpOAuthController::class, 'couper'])->middleware(['auth', 'throttle:20,1,mcp.couper'])->name('mcp.couper');
// Les adresses que cherchent les annuaires et les robots de sécurité (1er nov. 2026).
Route::redirect('/privacy', '/legal#confidentialite', 301);
Route::redirect('/confidentialite', '/legal#confidentialite', 301);
Route::redirect('/terms', '/legal#cgu', 301);
Route::redirect('/cgu', '/legal#cgu', 301);
Route::redirect('/mentions-legales', '/legal#mentions', 301);
// L'édition annuaire du serveur MCP et le compte de relecture des annuaires (1er nov. 2026).
Route::post('/oauth/relecture', [\App\Http\Controllers\McpOAuthController::class, 'relecture'])->middleware('throttle:5,1,oauth.relecture')->name('oauth.relecture');
Route::get('/.well-known/oauth-protected-resource/mcp/app', [\App\Http\Controllers\McpOAuthController::class, 'ressource']);
Route::get('/.well-known/oauth-authorization-server/mcp/app', [\App\Http\Controllers\McpOAuthController::class, 'serveur']);
Route::get('/.well-known/openai-apps-challenge', [\App\Http\Controllers\Admin\AnnuairesController::class, 'defiOpenai'])->middleware('throttle:60,1,openai.defi');
// « Ajouter à Cursor » (2 nov. 2026) : un lien https à nous, qui passe par la page officielle de Cursor (elle ouvre Cursor et installe
// le serveur Tchin complet). La config est {"url":"https://tchin.tech/mcp"} en base64, comme le veut Cursor.
Route::get('/mcp/cursor', fn () => redirect()->away('https://cursor.com/install-mcp?name=tchin&config='.base64_encode(json_encode(['url' => 'https://tchin.tech/mcp'], JSON_UNESCAPED_SLASHES))))->name('mcp.cursor');
Route::match(['get', 'post', 'delete', 'options'], '/mcp/app', \App\Http\Controllers\McpController::class)->middleware('throttle:300,1,mcp.app')->name('mcp.app');
// Les pages des IA (1er nov. 2026) : confirmer une demande préparée par une IA avec le Tchin PIN, ouvrir un relevé PDF.
Route::get('/ia/confirmer/{jeton}', [\App\Http\Controllers\McpDemandeController::class, 'page'])->middleware(['notblocked', 'throttle:60,1,ia.confirmer.page'])->name('ia.confirmer');
Route::post('/ia/confirmer/{jeton}', [\App\Http\Controllers\McpDemandeController::class, 'decider'])->middleware(['notblocked', 'throttle:20,1,ia.confirmer'])->name('ia.confirmer.decider');
Route::get('/ia/fichier/{jeton}', [\App\Http\Controllers\McpDemandeController::class, 'fichier'])->middleware(['notblocked', 'throttle:30,1,ia.fichier'])->name('ia.fichier');
Route::match(['get', 'post', 'delete', 'options'], '/mcp', \App\Http\Controllers\McpController::class)->middleware('throttle:120,1,mcp')->name('mcp');
Route::get('/pay/{link}', [PaymentLinkController::class, 'show'])->name('pay.show');
// L'état d'un paiement en JSON, pour les assistants d'IA qui accompagnent le client (20 oct. 2026). Rien de privé.
Route::get('/pay/{token}/etat', function (string $token) {
    try {
        $f = \App\Services\PaiementsConversation::etat($token);
    } catch (\DomainException $e) {
        return response()->json(['erreur' => 'introuvable'], 404);
    }

    return response()->json(['statut' => $f['statut'], 'titre' => $f['titre'], 'montant' => $f['montant'], 'devise' => 'XOF', 'marchand' => $f['marchand']['nom'], 'test' => $f['test']])
        ->header('Access-Control-Allow-Origin', '*')->header('Cache-Control', 'no-store');
})->where('token', '[A-Za-z0-9]{6,40}')->middleware('throttle:60,1,pay.etat')->name('pay.etat');
// Formulaire de paiement : le client envoie ses réponses avant de payer (18 oct. 2026).
// Letou sur la page de paiement (18 oct. 2026).
Route::post('/pay/{link}/letou', [\App\Http\Controllers\LetouPaiementController::class, 'demander'])->middleware('throttle:12,1,pay.letou')->name('pay.letou');
Route::post('/pay/{link}/letou/{echange}/avis', [\App\Http\Controllers\LetouPaiementController::class, 'avis'])->whereNumber('echange')->middleware('throttle:30,1,pay.letou.avis')->name('pay.letou.avis');
// Crypto (19 oct. 2026) : la page de paiement seul, ouverte dans le navigateur du portefeuille.
Route::get('/pay/{link}/portefeuille/{jeton}', function (\App\Models\PaymentLink $link, string $jeton) {
    $p = \App\Models\PaiementCrypto::where('payment_link_id', $link->id)->where('jeton', $jeton)->firstOrFail();
    abort_unless(in_array($p->devise, ['USDT', 'TRX', 'BNB'], true), 404);

    return view('pay.portefeuille', ['link' => $link, 'p' => \App\Services\PaiementsCrypto::verifier($p)]);
})->whereUuid('jeton')->middleware('throttle:30,1,pay.portefeuille')->name('pay.portefeuille');
// Payer avec son compte Tchin dans la feuille de paiement (19 oct. 2026).
Route::post('/pay/{link}/tchin/compte', [\App\Http\Controllers\PaiementTchinController::class, 'compte'])->middleware('throttle:20,1,pay.tchin.compte')->name('pay.tchin.compte');
Route::post('/pay/{link}/tchin/deverrouiller', [\App\Http\Controllers\PaiementTchinController::class, 'deverrouiller'])->middleware('throttle:10,1,pay.tchin.deverrouiller')->name('pay.tchin.deverrouiller');
Route::post('/pay/{link}/tchin/payer', [\App\Http\Controllers\PaiementTchinController::class, 'payer'])->middleware('throttle:10,1,pay.tchin.payer')->name('pay.tchin.payer');
Route::post('/pay/{link}/contact', [\App\Http\Controllers\FormulairesPaiementController::class, 'contact'])->middleware('throttle:10,1,pay.contact')->name('pay.contact');
Route::post('/pay/{link}/fichier', [\App\Http\Controllers\FormulairesPaiementController::class, 'fichier'])->middleware('throttle:20,1,pay.fichier')->name('pay.fichier');
Route::post('/pay/{link}/reponses', [\App\Http\Controllers\FormulairesPaiementController::class, 'repondre'])->middleware('throttle:20,1,pay.reponses')->name('pay.reponses');
// Le lien de retrait, côté bénéficiaire (18 oct. 2026) : public, protégé par son jeton.
Route::get('/retrait/{lien}', [\App\Http\Controllers\LienRetraitController::class, 'show'])->where('lien', '[a-z0-9]{10,24}')->name('retrait.lien');
Route::post('/retrait/{lien}', [\App\Http\Controllers\LienRetraitController::class, 'retirer'])->where('lien', '[a-z0-9]{10,24}')->middleware('throttle:10,1,retrait.lien.retirer')->name('retrait.lien.retirer');
Route::get('/retrait/{lien}/etat', [\App\Http\Controllers\LienRetraitController::class, 'etat'])->where('lien', '[a-z0-9]{10,24}')->middleware('throttle:60,1,retrait.lien.etat')->name('retrait.lien.etat');
// Le lien d'invitation du parrainage (17 oct. 2026) : public, garde le code 30 jours.
Route::get('/r/{code}', [\App\Http\Controllers\ReferralController::class, 'invitation'])->middleware('throttle:30,1,parrainage.invitation')->where('code', '[A-Za-z0-9]{3,16}')->name('parrainage.invitation');

Route::middleware('throttle:pay')->post('/pay/{link}', [PaymentLinkController::class, 'pay'])->name('pay.pay');
// Interrogée par la page d'attente toutes les quelques secondes : 60 par minute laisse de la marge.
Route::middleware('throttle:60,1')->get('/pay/{link}/statut', [PaymentLinkController::class, 'statut'])->name('pay.statut');
Route::post('/pay/{link}/annuler', [PaymentLinkController::class, 'cancel'])->name('pay.cancel');
// Payer en crypto sur la page de paiement (2 oct. 2026) : le montant unique et l'adresse, puis le suivi.
Route::middleware('throttle:20,1,pay.crypto')->post('/pay/{link}/crypto', [PaymentLinkController::class, 'crypto'])->name('pay.crypto');
Route::middleware('throttle:60,1,pay.crypto.etat')->get('/pay/{link}/crypto/{jeton}', [PaymentLinkController::class, 'cryptoEtat'])->whereUuid('jeton')->name('pay.crypto.etat');
Route::middleware('throttle:10,1,pay.crypto.simuler')->post('/pay/{link}/crypto/{jeton}/simuler', [PaymentLinkController::class, 'cryptoSimuler'])->whereUuid('jeton')->name('pay.crypto.simuler');

/*
|--------------------------------------------------------------------------
| API publique (clés marchand) — v1
|--------------------------------------------------------------------------
*/
Route::middleware(['apikey', 'throttle:api'])->prefix('api/v1')->group(function () {
    Route::post('/payments', [PublicApiController::class, 'createPayment']);
    Route::post('/payments/{token}/charge', [PublicApiController::class, 'chargePayment'])->middleware(\App\Http\Middleware\AncienneApi::class); // paiement direct (SoftPay) : retiré (410) depuis le 3 nov. 2026
    Route::get('/payments/{token}/status', [PublicApiController::class, 'paymentStatus']);
    Route::get('/methods', [PublicApiController::class, 'paymentMethods']);
    // Payer en crypto, sans redirection (2 oct. 2026) : le montant unique et l'adresse ; le suivi ; la simulation (sandbox).
    Route::post('/payments/{token}/crypto', [PublicApiController::class, 'cryptoPayment'])->middleware(\App\Http\Middleware\AncienneApi::class); // retiré (410) depuis le 3 nov. 2026
    Route::get('/payments/{token}/crypto/{payment}', [PublicApiController::class, 'cryptoPaymentStatus'])->whereUuid('payment');
    Route::post('/payments/{token}/crypto/{payment}/simulate', [PublicApiController::class, 'cryptoPaymentSimulate'])->whereUuid('payment');
    Route::post('/disburse/initiate', [PublicApiController::class, 'disburseInitiate']);
    Route::post('/disburse/submit', [PublicApiController::class, 'disburseSubmit']);
    Route::post('/disburse/status', [PublicApiController::class, 'disburseStatus']);
    // Retraits en crypto par l'API (2 oct. 2026) : USDT, TRX, BNB, SOL, depuis votre solde crypto.
    Route::post('/payouts/crypto', [PublicApiController::class, 'cryptoPayout']);
    Route::get('/payouts/crypto/{payout}', [PublicApiController::class, 'cryptoPayoutStatus'])->whereUuid('payout');
    // « Recevoir » (19 oct. 2026) : le client choisit où recevoir, dans la feuille (TchinPay.receive).
    Route::post('/payouts/links', [\App\Http\Controllers\Api\PayoutLinkApiController::class, 'store']);
    Route::get('/payouts/links/{token}', [\App\Http\Controllers\Api\PayoutLinkApiController::class, 'show'])->where('token', '[a-z0-9]{10,24}');
    Route::post('/payouts/links/{token}/cancel', [\App\Http\Controllers\Api\PayoutLinkApiController::class, 'cancel'])->where('token', '[a-z0-9]{10,24}');
    Route::get('/balance', [PublicApiController::class, 'balance']);

    // Vérification d'identité (17 oct. 2026) : payée sur le solde, ouverte avec js/tchin-kyc.js.
    Route::post('/kyc/verifications', [\App\Http\Controllers\Api\KycApiController::class, 'store']);
    Route::get('/kyc/verifications/{id}', [\App\Http\Controllers\Api\KycApiController::class, 'show'])->where('id', 'kyc_[A-Za-z0-9]{20,40}');

    // Le paiement en caisse (20 oct. 2026) : la caisse envoie un montant à un écran client ; visage puis Tchin PIN.
    Route::get('/terminals', [\App\Http\Controllers\Api\CaisseApiController::class, 'terminals']);
    Route::post('/terminal/payments', [\App\Http\Controllers\Api\CaisseApiController::class, 'store']);
    Route::get('/terminal/payments/{id}', [\App\Http\Controllers\Api\CaisseApiController::class, 'show'])->where('id', 'pvc_[a-z0-9]{24}');
    Route::post('/terminal/payments/{id}/cancel', [\App\Http\Controllers\Api\CaisseApiController::class, 'cancel'])->where('id', 'pvc_[a-z0-9]{24}');

    // Abonnements récurrents
    Route::post('/subscriptions', [SubscriptionApiController::class, 'store'])->middleware(\App\Http\Middleware\AncienneApi::class); // avec customer_phone : retiré (410) depuis le 3 nov. 2026
    Route::get('/subscriptions', [SubscriptionApiController::class, 'index']);
    Route::get('/subscriptions/{reference}', [SubscriptionApiController::class, 'show']);
    Route::post('/subscriptions/{reference}/cancel', [SubscriptionApiController::class, 'cancel']);
    Route::get('/subscriptions/{reference}/charges', [SubscriptionApiController::class, 'charges']);
});


Route::middleware(['auth', 'notblocked'])->group(function () {
    Route::view('/tableau-de-bord', 'pages.dashboard')->name('dashboard');
    // La banque n'ouvre qu'une fois le contrat d'ouverture signé.
    Route::get('/banque', [\App\Http\Controllers\BankController::class, 'index'])->name('banque');
    // Le coffre (20 oct. 2026) : dépôts Mobile Money réguliers, bloqués jusqu'à une date (App\Services\Coffres).
    Route::get('/banque/coffres', [\App\Http\Controllers\CoffreController::class, 'liste'])->middleware('throttle:60,1,coffres.liste')->name('coffres.liste');
    Route::post('/banque/coffres/devis', [\App\Http\Controllers\CoffreController::class, 'devis'])->middleware('throttle:60,1,coffres.devis')->name('coffres.devis');
    Route::post('/banque/coffres', [\App\Http\Controllers\CoffreController::class, 'creer'])->middleware('throttle:10,1,coffres.creer')->name('coffres.creer');
    Route::post('/banque/coffres/{jeton}/arreter', [\App\Http\Controllers\CoffreController::class, 'arreter'])->whereUuid('jeton')->middleware('throttle:10,1,coffres.arreter')->name('coffres.arreter');
    Route::post('/banque/coffres/{jeton}/reprendre', [\App\Http\Controllers\CoffreController::class, 'reprendre'])->whereUuid('jeton')->middleware('throttle:10,1,coffres.reprendre')->name('coffres.reprendre');
    Route::post('/banque/contrat/champ', [\App\Http\Controllers\BankContractController::class, 'champ'])->name('banque.contrat.champ');
    Route::post('/banque/contrat/signer', [\App\Http\Controllers\BankContractController::class, 'signer'])->name('banque.contrat.signer');
    Route::get('/banque/contrat/pdf', [\App\Http\Controllers\BankContractController::class, 'pdf'])->name('banque.contrat.pdf');

    // Épargne : l'argent va et vient entre le solde disponible et l'épargne du même pays.
    Route::post('/banque/epargne/deposer', [\App\Http\Controllers\SavingsController::class, 'deposit'])->name('epargne.depot');
    Route::post('/banque/epargne/retirer', [\App\Http\Controllers\SavingsController::class, 'withdraw'])->name('epargne.retrait');
    Route::get('/parrainage', [\App\Http\Controllers\ReferralController::class, 'show'])->name('parrainage');
    Route::post('/parrainage/code', [\App\Http\Controllers\ReferralController::class, 'updateCode'])->name('parrainage.code');
    Route::post('/parrainage/parrain', [\App\Http\Controllers\ReferralController::class, 'setParrain'])->name('parrainage.parrain');
    Route::post('/parrainage/transferer', [\App\Http\Controllers\ReferralPayoutController::class, 'transfer'])->name('parrainage.transfer');
    Route::post('/parrainage/retirer', [\App\Http\Controllers\ReferralPayoutController::class, 'withdraw'])->name('parrainage.withdraw');
    // La page Transactions (17 oct. 2026) : resume du mois, filtres, detail.
    Route::get('/transactions', [\App\Http\Controllers\TransactionsController::class, 'index'])->name('transactions');
    Route::post('/transfert', [\App\Http\Controllers\TransferController::class, 'store'])->middleware('throttle:20,1,transfert')->name('transfert');
    // Le Tchin PIN ou la biométrie avant de déplacer (2 oct. 2026) : le défi de CE déplacement.
    Route::post('/transfert/defi', [\App\Http\Controllers\TransferController::class, 'defi'])->middleware('throttle:20,1,transfert.defi')->name('transfert.defi');
    Route::post('/transfert-utilisateur/verifier', [\App\Http\Controllers\UserTransferController::class, 'lookup'])->middleware('throttle:30,1,user.transfer.lookup')->name('user.transfer.lookup');
    Route::post('/transfert-utilisateur', [\App\Http\Controllers\UserTransferController::class, 'store'])->name('user.transfer');
    // Le scanner (27 sept. 2026) : envoyer de l'argent ou des TRX à un compte Tchin, confirmé par le Tchin PIN.
    Route::get('/scanner/etat', [\App\Http\Controllers\ScannerController::class, 'etat'])->middleware('throttle:60,1,scanner.etat')->name('scanner.etat');
    Route::post('/scanner/trouver', [\App\Http\Controllers\ScannerController::class, 'trouver'])->middleware('throttle:40,1,scanner.trouver')->name('scanner.trouver');
    Route::post('/scanner/pin', [\App\Http\Controllers\ScannerController::class, 'pin'])->middleware('throttle:10,1,scanner.pin')->name('scanner.pin');
    Route::post('/scanner/envoyer', [\App\Http\Controllers\ScannerController::class, 'envoyer'])->middleware('throttle:20,1,scanner.envoyer')->name('scanner.envoyer');
    Route::post('/scanner/defi', [\App\Http\Controllers\ScannerController::class, 'defi'])->middleware('throttle:20,1,scanner.defi')->name('scanner.defi');
    // La première visite (28 sept. 2026) : créer le Tchin PIN, puis activer la biométrie de l'appareil.
    Route::post('/securite/pin', [\App\Http\Controllers\SecuriteController::class, 'pin'])->middleware('throttle:10,1,securite.pin')->name('securite.pin');
    Route::post('/securite/biometrie/options', [\App\Http\Controllers\SecuriteController::class, 'biometrieOptions'])->middleware('throttle:10,1,securite.biometrie.options')->name('securite.biometrie.options');
    Route::post('/securite/biometrie', [\App\Http\Controllers\SecuriteController::class, 'biometrie'])->middleware('throttle:10,1,securite.biometrie')->name('securite.biometrie');
    // Un appareil qui a déjà une clé (passkey synchronisée) se fait reconnaître (2 oct. 2026).
    Route::post('/securite/biometrie/reconnaitre/options', [\App\Http\Controllers\SecuriteController::class, 'biometrieReconnaitreOptions'])->middleware('throttle:10,1,securite.biometrie.reconnaitre.options')->name('securite.biometrie.reconnaitre.options');
    Route::post('/securite/biometrie/reconnaitre', [\App\Http\Controllers\SecuriteController::class, 'biometrieReconnaitre'])->middleware('throttle:10,1,securite.biometrie.reconnaitre')->name('securite.biometrie.reconnaitre');
    // Demandé une seule fois ; ensuite Paramètres : changer le PIN, retirer la biométrie d'un appareil.
    Route::post('/securite/vue', [\App\Http\Controllers\SecuriteController::class, 'vue'])->middleware('throttle:10,1,securite.vue')->name('securite.vue');
    Route::post('/securite/pin/verifier', [\App\Http\Controllers\SecuriteController::class, 'pinVerifier'])->middleware('throttle:10,1,securite.pin.verifier')->name('securite.pin.verifier');
    Route::post('/securite/pin/changer', [\App\Http\Controllers\SecuriteController::class, 'pinChanger'])->middleware('throttle:10,1,securite.pin.changer')->name('securite.pin.changer');
    Route::post('/securite/biometrie/retirer', [\App\Http\Controllers\SecuriteController::class, 'biometrieRetirer'])->middleware('throttle:10,1,securite.biometrie.retirer')->name('securite.biometrie.retirer');
    Route::post('/retrait', [\App\Http\Controllers\WithdrawController::class, 'store'])->name('retrait');
    // Le retrait Mobile Money (26 sept. 2026) : suivi étape par étape (App\Services\RetraitsArgent).
    Route::post('/retrait-argent', [\App\Http\Controllers\RetraitArgentController::class, 'store'])->middleware('throttle:6,1,retrait.argent')->name('retrait.argent');
    Route::post('/retrait-argent/defi', [\App\Http\Controllers\RetraitArgentController::class, 'defi'])->middleware('throttle:20,1,retrait.argent.defi')->name('retrait.argent.defi');
    Route::get('/retrait-argent/{jeton}/etat', [\App\Http\Controllers\RetraitArgentController::class, 'etat'])->whereUuid('jeton')->middleware('throttle:60,1,retrait.argent.etat')->name('retrait.argent.etat');
    // Le multi-envoi (comptes Business) : plusieurs destinataires en une fois (App\Services\EnvoisMultiples).
    Route::post('/envoi-multiple', [\App\Http\Controllers\EnvoiMultipleController::class, 'store'])->middleware('throttle:6,1,envoi.multiple')->name('envoi.multiple');
    // Le transfert Mobile Money → Mobile Money (App\Services\Transferts).
    Route::post('/transfert-argent/devis', [\App\Http\Controllers\TransfertArgentController::class, 'devis'])->middleware('throttle:30,1,transfert.argent.devis')->name('transfert.argent.devis');
    Route::post('/transfert-argent', [\App\Http\Controllers\TransfertArgentController::class, 'store'])->middleware('throttle:6,1,transfert.argent')->name('transfert.argent');
    Route::get('/transfert-argent/historique', [\App\Http\Controllers\TransfertArgentController::class, 'historique'])->middleware('throttle:30,1,transfert.argent.historique')->name('transfert.argent.historique');
    Route::get('/transfert-argent/{jeton}/etat', [\App\Http\Controllers\TransfertArgentController::class, 'etat'])->whereUuid('jeton')->middleware('throttle:90,1,transfert.argent.etat')->name('transfert.argent.etat');
    Route::post('/transfert-argent/{jeton}/maintenant', [\App\Http\Controllers\TransfertArgentController::class, 'maintenant'])->whereUuid('jeton')->middleware('throttle:10,1,transfert.argent.maintenant')->name('transfert.argent.maintenant');
    Route::post('/transfert-argent/{jeton}/annuler', [\App\Http\Controllers\TransfertArgentController::class, 'annuler'])->whereUuid('jeton')->middleware('throttle:10,1,transfert.argent.annuler')->name('transfert.argent.annuler');
    Route::post('/envoi-multiple/devis', [\App\Http\Controllers\EnvoiMultipleController::class, 'devis'])->middleware('throttle:30,1,envoi.multiple.devis')->name('envoi.multiple.devis');
    Route::post('/envoi-multiple/defi', [\App\Http\Controllers\EnvoiMultipleController::class, 'defi'])->middleware('throttle:20,1,envoi.multiple.defi')->name('envoi.multiple.defi');
    Route::get('/envoi-multiple/{jeton}/etat', [\App\Http\Controllers\EnvoiMultipleController::class, 'etat'])->whereUuid('jeton')->middleware('throttle:90,1,envoi.multiple.etat')->name('envoi.multiple.etat');
    Route::post('/depot', [DepositController::class, 'store'])->name('depot');
    Route::post('/depot/{token}/confirmer', [DepositController::class, 'confirmer'])->where('token', '[A-Za-z0-9_\-]+')->middleware('throttle:10,1,depot.confirmer')->name('depot.confirmer');
    Route::get('/depot/{token}/etat', [DepositController::class, 'etat'])->where('token', '[A-Za-z0-9_\-]+')->middleware('throttle:60,1,depot.etat')->name('depot.etat');
    // Les dépôts en TRON : une adresse neuve par dépôt, surveillée par crypto:surveiller.
    Route::post('/depot-crypto', [\App\Http\Controllers\DepotCryptoController::class, 'store'])->middleware('throttle:10,1,crypto.depot')->name('crypto.depot');
    Route::get('/depot-crypto/taux', [\App\Http\Controllers\DepotCryptoController::class, 'taux'])->middleware('throttle:30,1,crypto.taux')->name('crypto.taux');
    Route::post('/depot-crypto/{depot}/preparer', [\App\Http\Controllers\DepotCryptoController::class, 'preparer'])->whereUuid('depot')->middleware('throttle:20,1,crypto.depot.preparer')->name('crypto.depot.preparer');
    Route::post('/depot-crypto/{depot}/diffuser', [\App\Http\Controllers\DepotCryptoController::class, 'diffuser'])->whereUuid('depot')->middleware('throttle:20,1,crypto.depot.diffuser')->name('crypto.depot.diffuser');
    Route::get('/depot-crypto/{depot}/etat', [\App\Http\Controllers\DepotCryptoController::class, 'etat'])->whereUuid('depot')->middleware('throttle:60,1,crypto.depot.etat')->name('crypto.depot.etat');
    // Les retraits en TRON : signés et envoyés par le portefeuille de retrait (RetraitsCrypto).
    Route::post('/retrait-crypto', [\App\Http\Controllers\RetraitCryptoController::class, 'store'])->middleware('throttle:6,1,crypto.retrait')->name('crypto.retrait');
    Route::post('/retrait-crypto/defi', [\App\Http\Controllers\RetraitCryptoController::class, 'defi'])->middleware('throttle:20,1,crypto.retrait.defi')->name('crypto.retrait.defi');
    Route::get('/retrait-crypto/adresse', [\App\Http\Controllers\RetraitCryptoController::class, 'adresse'])->middleware('throttle:40,1,crypto.retrait.adresse')->name('crypto.retrait.adresse');
    Route::get('/retrait-crypto/{jeton}/etat', [\App\Http\Controllers\RetraitCryptoController::class, 'etat'])->whereUuid('jeton')->middleware('throttle:60,1,crypto.retrait.etat')->name('crypto.retrait.etat');

    // Fin d'incarnation : on referme la session marchand et on revient à la fiche.
    Route::post('/incarnation/fin', function (\Illuminate\Http\Request $request) {
        $admin = $request->session()->pull('impersonated_by');
        $user  = $request->user();
        Auth::logout();
        $request->session()->put('admin_id', $admin);

        return redirect()->route('admin.merchants.show', $user?->id ?: 1);
    })->name('impersonate.stop');
    Route::get('/verification', [KycController::class, 'show'])->name('verification');
    Route::post('/verification', [KycController::class, 'submit'])->name('verification.submit');

    Route::post('/compte/nom', function (\Illuminate\Http\Request $request) {
        $user = $request->user();
        // On ne bloque que la MODIFICATION d'une info déjà fournie : un compte vérifié
        // dont le nom d'entreprise est vide peut le renseigner une première fois.
        if ($user->identityLocked()) {
            return back()->withErrors(['business_name' => 'Modification impossible : vérification en cours ou approuvée.']);
        }
        $data = $request->validate([
            'business_name' => 'required|string|max:60',
            'owner_name'    => 'required|string|max:80',
            'country'       => 'required|string|size:2|in:'.implode(',', \App\Support\Pays::codesPour($user)),
            'phone'         => 'required|string|max:30',
        ]);
        $user->business_name = trim($data['business_name']);
        $user->owner_name = trim($data['owner_name']);
        $user->country = $data['country'];
        $user->phone = trim($data['phone']);
        $user->save();
        return back()->with('ok', 'Informations enregistrées.');
    })->name('compte.name');

    // Le profil (photo, informations, badges) et les paramètres du compte.
    Route::get('/profil', [\App\Http\Controllers\ProfileController::class, 'show'])->name('profil');
    Route::post('/profil', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profil.update');
    Route::post('/profil/avatar', [\App\Http\Controllers\ProfileController::class, 'choisirAvatar'])->name('profil.avatar');
    // La vérification d'identité, envoyée depuis l'onglet KYC du profil.
    Route::post('/profil/kyc', [KycController::class, 'envoyer'])->name('kyc.envoyer');
    // La page attend le verdict de la vérification automatique.
    Route::get('/profil/kyc/etat', [KycController::class, 'etat'])->name('kyc.etat');
    // Sur ordinateur : le code à scanner avec le téléphone (renouvelé par la page).
    Route::get('/profil/kyc/qr', [KycController::class, 'qr'])->middleware('throttle:30,1,kyc.qr')->name('kyc.qr');
    Route::post('/profil/photo', [\App\Http\Controllers\ProfileController::class, 'photo'])->name('profil.photo');
    Route::post('/profil/photo/retirer', [\App\Http\Controllers\ProfileController::class, 'retirerPhoto'])->name('profil.photo.retirer');
    Route::get('/parametres', [\App\Http\Controllers\ParametresController::class, 'show'])->name('parametres');
    Route::post('/parametres/notifications', [\App\Http\Controllers\ParametresController::class, 'notifications'])->name('parametres.notifications');
    Route::post('/parametres/releve', [\App\Http\Controllers\ParametresController::class, 'releve'])->name('parametres.releve');
    // Le visage pour le paiement par visage (17 oct. 2026) : quatre vues, analysées par kyc:verifier.
    Route::post('/parametres/visage', [\App\Http\Controllers\VisageController::class, 'enregistrer'])->middleware('throttle:8,10,parametres.visage')->name('parametres.visage');
    Route::get('/parametres/visage/etat', [\App\Http\Controllers\VisageController::class, 'etat'])->middleware('throttle:120,1,parametres.visage.etat')->name('parametres.visage.etat');
    Route::post('/parametres/visage/supprimer', [\App\Http\Controllers\VisageController::class, 'supprimer'])->middleware('throttle:10,1,parametres.visage.supprimer')->name('parametres.visage.supprimer');
    // Accepter ou non d'être débité par son visage (20 oct. 2026).
    Route::post('/parametres/visage/activer', [\App\Http\Controllers\VisageController::class, 'activer'])->middleware('throttle:20,1,parametres.visage.activer')->name('parametres.visage.activer');
    Route::post('/parametres/fuseau', [\App\Http\Controllers\ParametresController::class, 'fuseau'])->name('parametres.fuseau');
    Route::post('/parametres/devise', [\App\Http\Controllers\ParametresController::class, 'devise'])->name('parametres.devise');
    Route::post('/parametres/suppression/code', [\App\Http\Controllers\ParametresController::class, 'codeSuppression'])->middleware('throttle:10,1,parametres.suppression.code')->name('parametres.suppression.code');
    Route::post('/parametres/suppression', [\App\Http\Controllers\ParametresController::class, 'supprimer'])->middleware('throttle:10,1,parametres.suppression')->name('parametres.suppression');
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications');
    // La carte cadeau : les Tchin gagnés sur chaque dépôt (29 sept. 2026).
    Route::get('/cashback', [\App\Http\Controllers\CashbackController::class, 'index'])->name('cashback');
    // Le TPE des comptes Business (20 oct. 2026) : encaisser par visage (App\Services\PaiementsVisage).
    Route::post('/tpe/visage', [\App\Http\Controllers\TpeController::class, 'lancer'])->middleware('throttle:20,1,tpe.lancer')->name('tpe.lancer');
    Route::get('/tpe/visage/{paiement}', [\App\Http\Controllers\TpeController::class, 'etat'])->whereNumber('paiement')->middleware('throttle:240,1,tpe.etat')->name('tpe.etat');
    // Le client reconnu confirme avec SON Tchin PIN (20 oct. 2026).
    Route::post('/tpe/visage/{paiement}/pin', [\App\Http\Controllers\TpeController::class, 'confirmer'])->whereNumber('paiement')->middleware('throttle:30,1,tpe.confirmer')->name('tpe.confirmer');
    // Le TPE envoie le montant à un écran client associé (20 oct. 2026), et peut l'annuler.
    Route::post('/tpe/ecran', [\App\Http\Controllers\TpeController::class, 'versEcran'])->middleware('throttle:20,1,tpe.ecran')->name('tpe.ecran');
    Route::post('/tpe/visage/{paiement}/annuler', [\App\Http\Controllers\TpeController::class, 'annuler'])->whereNumber('paiement')->middleware('throttle:20,1,tpe.annuler')->name('tpe.annuler');
    // Les écrans clients du paiement en caisse (20 oct. 2026), gérés depuis la page API.
    Route::get('/caisse/ecrans', [\App\Http\Controllers\CaisseController::class, 'index'])->middleware('throttle:60,1,caisse.ecrans')->name('caisse.ecrans');
    Route::post('/caisse/ecrans', [\App\Http\Controllers\CaisseController::class, 'creer'])->middleware('throttle:20,1,caisse.ecrans.creer')->name('caisse.ecrans.creer');
    Route::post('/caisse/ecrans/{uid}/code', [\App\Http\Controllers\CaisseController::class, 'code'])->where('uid', 'ecr_[a-z0-9]{20}')->middleware('throttle:20,1,caisse.ecrans.code')->name('caisse.ecrans.code');
    Route::post('/caisse/ecrans/{uid}/retirer', [\App\Http\Controllers\CaisseController::class, 'retirer'])->where('uid', 'ecr_[a-z0-9]{20}')->middleware('throttle:20,1,caisse.ecrans.retirer')->name('caisse.ecrans.retirer');
    // Prélèvements (19 oct. 2026) : les abonnements payés avec le compte Tchin, leurs demandes de paiement.
    Route::get('/prelevements', [\App\Http\Controllers\PrelevementController::class, 'index'])->name('prelevements');
    Route::post('/prelevements/{ref}/annuler', [\App\Http\Controllers\PrelevementController::class, 'annuler'])->middleware('throttle:20,1,prelevements.annuler')->name('prelevements.annuler');
    Route::post('/prelevements/{ref}/resilier', [\App\Http\Controllers\PrelevementController::class, 'resilier'])->middleware('throttle:10,1,prelevements.resilier')->name('prelevements.resilier');
    // Convertir ses Tchin en argent (17 oct. 2026) : sur le solde d'un pays, sans frais, à partir de 500 F.
    Route::post('/cashback/convertir', [\App\Http\Controllers\CashbackController::class, 'convertir'])->middleware('throttle:10,1,cashback.convertir')->name('cashback.convertir');
    // Gratter une carte de cashback (17 oct. 2026) : ses Tchin sur la carte cadeau.
    Route::post('/cashback/{carte}/gratter', [\App\Http\Controllers\CashbackController::class, 'gratter'])->whereNumber('carte')->middleware('throttle:60,1,cashback.gratter')->name('cashback.gratter');
    // L'avis en direct : ce qui vient d'arriver (l'argent reçu d'un autre compte), relu toutes les 5 s par la page.
    Route::get('/notifications/direct', [\App\Http\Controllers\NotificationController::class, 'direct'])->middleware('throttle:40,1,notifications.direct')->name('notifications.direct');
    // Les notifications : les effacer, couper un type (glisser à droite), et les
    // appareils abonnés au push (Paramètres).
    Route::post('/notifications/couper', [\App\Http\Controllers\NotificationController::class, 'couper'])->name('notifications.couper');
    Route::post('/notifications/rallumer', [\App\Http\Controllers\NotificationController::class, 'rallumer'])->name('notifications.rallumer');
    Route::post('/notifications/push', [\App\Http\Controllers\NotificationController::class, 'abonner'])->middleware('throttle:30,1,notifications.push')->name('notifications.push');
    Route::delete('/notifications/push', [\App\Http\Controllers\NotificationController::class, 'desabonner'])->name('notifications.push.desabonner');
    Route::post('/notifications/push/essai', [\App\Http\Controllers\NotificationController::class, 'essai'])->middleware('throttle:6,1,notifications.push.essai')->name('notifications.push.essai');
    Route::delete('/notifications/{id}', [\App\Http\Controllers\NotificationController::class, 'supprimer'])->whereUuid('id')->name('notifications.supprimer');
    // Letou (21 oct. 2026) : la discussion avec l'assistant, qui lit le compte et agit (App\Services\LetouAgent).
    Route::get('/letou', [\App\Http\Controllers\LetouController::class, 'page'])->name('letou');
    Route::get('/letou/discussions', [\App\Http\Controllers\LetouController::class, 'discussions'])->name('letou.discussions');
    Route::get('/letou/discussions/{d}', [\App\Http\Controllers\LetouController::class, 'voir'])->whereNumber('d')->name('letou.voir');
    Route::post('/letou/discussions/{d}/renommer', [\App\Http\Controllers\LetouController::class, 'renommer'])->whereNumber('d')->middleware('throttle:30,1,letou.renommer')->name('letou.renommer');
    Route::delete('/letou/discussions/{d}', [\App\Http\Controllers\LetouController::class, 'supprimer'])->whereNumber('d')->middleware('throttle:30,1,letou.supprimer')->name('letou.supprimer');
    Route::post('/letou/discussions/{d}/defi', [\App\Http\Controllers\LetouController::class, 'defi'])->whereNumber('d')->middleware('throttle:20,1,letou.defi')->name('letou.defi');
    Route::post('/letou/discussions/{d}/ouvrir', [\App\Http\Controllers\LetouController::class, 'ouvrir'])->whereNumber('d')->middleware('throttle:10,1,letou.ouvrir')->name('letou.ouvrir');
    Route::post('/letou/discussions/{d}/verrou', [\App\Http\Controllers\LetouController::class, 'verrou'])->whereNumber('d')->middleware('throttle:10,1,letou.verrou')->name('letou.verrou');
    Route::post('/letou/pieces', [\App\Http\Controllers\LetouController::class, 'deposer'])->middleware('throttle:90,1,letou.pieces')->name('letou.pieces');
    Route::get('/letou/pieces/{piece}', [\App\Http\Controllers\LetouController::class, 'montrer'])->whereNumber('piece')->name('letou.piece');
    Route::delete('/letou/pieces/{piece}', [\App\Http\Controllers\LetouController::class, 'retirerPiece'])->whereNumber('piece')->name('letou.piece.retirer');
    Route::post('/letou/envoyer', [\App\Http\Controllers\LetouController::class, 'envoyer'])->middleware('throttle:20,1,letou.envoyer')->name('letou.envoyer');
    Route::post('/letou/actions/{a}/defi', [\App\Http\Controllers\LetouController::class, 'defiAction'])->whereNumber('a')->middleware('throttle:20,1,letou.action.defi')->name('letou.action.defi');
    Route::post('/letou/actions/{a}/confirmer', [\App\Http\Controllers\LetouController::class, 'confirmerAction'])->whereNumber('a')->middleware('throttle:10,1,letou.action.confirmer')->name('letou.action.confirmer');
    Route::get('/letou/actions/{a}/cle', [\App\Http\Controllers\LetouController::class, 'cleAction'])->whereNumber('a')->middleware('throttle:10,1,letou.action.cle')->name('letou.action.cle');
    Route::post('/letou/actions/{a}/annuler', [\App\Http\Controllers\LetouController::class, 'annulerAction'])->whereNumber('a')->middleware('throttle:20,1,letou.action.annuler')->name('letou.action.annuler');
    Route::post('/letou/actions/{a}/repondre', [\App\Http\Controllers\LetouController::class, 'repondreAction'])->whereNumber('a')->middleware('throttle:20,1,letou.action.repondre')->name('letou.action.repondre');
    Route::post('/letou/transcrire', [\App\Http\Controllers\LetouController::class, 'transcrire'])->middleware('throttle:20,1,letou.transcrire')->name('letou.transcrire');
    Route::post('/letou/live', [\App\Http\Controllers\LetouController::class, 'live'])->middleware('throttle:10,1,letou.live')->name('letou.live');
    Route::post('/letou/live/{d}/outil', [\App\Http\Controllers\LetouController::class, 'liveOutil'])->whereNumber('d')->middleware('throttle:60,1,letou.live.outil')->name('letou.live.outil');
    Route::post('/letou/live/{d}/voix', [\App\Http\Controllers\LetouController::class, 'voixLive'])->whereNumber('d')->middleware('throttle:180,1,letou.live.voix')->name('letou.live.voix');
    Route::post('/letou/live/{d}/dit', [\App\Http\Controllers\LetouController::class, 'liveDit'])->whereNumber('d')->middleware('throttle:120,1,letou.live.dit')->name('letou.live.dit');
    // Letou v3 (21 oct. 2026) : régénérer, modifier, avis, voix, partage, export, mémoire, tâches.
    Route::post('/letou/messages/{m}/regenerer', [\App\Http\Controllers\LetouController::class, 'regenerer'])->whereNumber('m')->middleware('throttle:20,1,letou.regenerer')->name('letou.regenerer');
    Route::post('/letou/messages/{m}/modifier', [\App\Http\Controllers\LetouController::class, 'modifier'])->whereNumber('m')->middleware('throttle:20,1,letou.modifier')->name('letou.modifier');
    Route::post('/letou/messages/{m}/avis', [\App\Http\Controllers\LetouController::class, 'avis'])->whereNumber('m')->middleware('throttle:60,1,letou.avis')->name('letou.avis');
    Route::get('/letou/messages/{m}/voix', [\App\Http\Controllers\LetouController::class, 'voix'])->whereNumber('m')->middleware('throttle:30,1,letou.voix')->name('letou.voix');
    Route::get('/letou/discussions/{d}/pdf', [\App\Http\Controllers\LetouController::class, 'exporter'])->whereNumber('d')->middleware('throttle:10,1,letou.pdf')->name('letou.pdf');
    Route::get('/letou/memoires', [\App\Http\Controllers\LetouController::class, 'memoires'])->name('letou.memoires');
    Route::delete('/letou/memoires/{memoire}', [\App\Http\Controllers\LetouController::class, 'oublier'])->whereNumber('memoire')->name('letou.oublier');
    Route::get('/letou/mentions', [\App\Http\Controllers\LetouController::class, 'mentions'])->middleware('throttle:120,1,letou.mentions')->name('letou.mentions');
    Route::get('/letou/taches', [\App\Http\Controllers\LetouController::class, 'taches'])->name('letou.taches');
    Route::delete('/letou/taches/{tache}', [\App\Http\Controllers\LetouController::class, 'arreterTache'])->whereNumber('tache')->name('letou.tache.arreter');
    // Les agents du marchand (21 oct. 2026) : créer, modifier, supprimer, leur confier une tâche.

    // API (applications + clés)
    Route::get('/api', [ApiAppController::class, 'index'])->name('api');
    Route::post('/api', [ApiAppController::class, 'store'])->name('api.store');
    Route::post('/api/modifier', [ApiAppController::class, 'update'])->name('api.update');
    Route::post('/api/supprimer', [ApiAppController::class, 'destroy'])->name('api.destroy');
    Route::post('/api/otp', [ApiAppController::class, 'otpRequest'])->name('api.otp');
    Route::post('/api/otp/verify', [ApiAppController::class, 'otpVerify'])->name('api.otp.verify');
    Route::get('/api/{app}/cles', [ApiAppController::class, 'keys'])->name('api.keys');
    // Voir les clés : Tchin PIN ou biométrie à chaque fois (19 oct. 2026).
    Route::post('/api/{app}/cles/defi', [ApiAppController::class, 'clesDefi'])->middleware('throttle:20,1,api.cles.defi')->name('api.cles.defi');
    Route::post('/api/{app}/cles/voir', [ApiAppController::class, 'clesVoir'])->middleware('throttle:10,1,api.cles.voir')->name('api.cles.voir');

    // Liens de paiement (marchand)
    Route::get('/liens', [PaymentLinkController::class, 'index'])->name('links');
    Route::post('/liens', [PaymentLinkController::class, 'store'])->name('links.store');
    Route::post('/liens/modifier', [PaymentLinkController::class, 'update'])->name('links.update');
    Route::post('/liens/supprimer', [PaymentLinkController::class, 'destroy'])->name('links.destroy');
    // Mettre un lien en pause / le réactiver (18 oct. 2026).
    Route::post('/liens/basculer', function (\Illuminate\Http\Request $r) {
        $l = $r->user()->paymentLinks()->where('token', (string) $r->input('token'))->firstOrFail();
        $l->forceFill(['active' => ! $l->active])->save();

        return back()->with('ok', $l->active ? 'Lien réactivé : il est de nouveau payable.' : 'Lien en pause : plus personne ne peut le payer.');
    })->name('links.basculer');
    // Les formulaires de paiement (18 oct. 2026) : l'éditeur et les réponses.
    Route::get('/liens/formulaires/nouveau', [\App\Http\Controllers\FormulairesPaiementController::class, 'creer'])->name('liens.formulaires.creer');
    Route::post('/liens/formulaires', [\App\Http\Controllers\FormulairesPaiementController::class, 'enregistrer'])->middleware('throttle:30,1,liens.formulaires')->name('liens.formulaires.enregistrer');
    Route::get('/liens/{link}/formulaire', [\App\Http\Controllers\FormulairesPaiementController::class, 'editer'])->name('liens.formulaires.editer');
    Route::get('/liens/{link}/reponses', [\App\Http\Controllers\FormulairesPaiementController::class, 'reponses'])->name('liens.formulaires.reponses');
    Route::get('/liens/{link}/reponses/{reponse}/fichier/{question}', [\App\Http\Controllers\FormulairesPaiementController::class, 'telecharger'])->whereNumber('reponse')->name('liens.formulaires.fichier');
    Route::get('/liens/{link}/reponses.xlsx', [\App\Http\Controllers\FormulairesPaiementController::class, 'excel'])->name('liens.formulaires.excel');
    Route::post('/liens/{link}/reponses/{reponse}/supprimer', [\App\Http\Controllers\FormulairesPaiementController::class, 'supprimer'])->whereNumber('reponse')->name('liens.formulaires.supprimer');
    Route::post('/liens/{link}/reponses/{reponse}/relancer', [\App\Http\Controllers\FormulairesPaiementController::class, 'relancer'])->whereNumber('reponse')->middleware('throttle:20,1,liens.relancer')->name('liens.formulaires.relancer');
    Route::get('/liens/{link}/reponses.csv', [\App\Http\Controllers\FormulairesPaiementController::class, 'csv'])->name('liens.formulaires.csv');
    // Les liens de retrait (18 oct. 2026) : le marchand envoie de l'argent à quelqu'un par e-mail.
    Route::post('/liens/retraits', [\App\Http\Controllers\LienRetraitController::class, 'store'])->middleware('throttle:20,1,liens.retraits.store')->name('liens.retraits.store');
    Route::post('/liens/retraits/{lien}', [\App\Http\Controllers\LienRetraitController::class, 'update'])->middleware('throttle:20,1,liens.retraits.update')->name('liens.retraits.update');
    Route::post('/liens/retraits/{lien}/renvoyer', [\App\Http\Controllers\LienRetraitController::class, 'renvoyer'])->middleware('throttle:6,10,liens.retraits.renvoyer')->name('liens.retraits.renvoyer');
    Route::post('/liens/retraits/{lien}/annuler', [\App\Http\Controllers\LienRetraitController::class, 'annuler'])->name('liens.retraits.annuler');
});

Route::post('/logout', function (\Illuminate\Http\Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->name('logout');

/*
|--------------------------------------------------------------------------
| Administration (/wintg)
|--------------------------------------------------------------------------
*/

Route::prefix('wintg')->group(function () {
    Route::get('/', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1')->name('admin.login.post');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

    Route::middleware('admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

        Route::get('/marchands', [AdminMerchantController::class, 'index'])->name('admin.merchants');
        Route::get('/marchands/{user}', [AdminMerchantController::class, 'show'])->name('admin.merchants.show');
        Route::post('/marchands/{user}/bloquer', [AdminMerchantController::class, 'block'])->name('admin.merchants.block');
        Route::post('/marchands/{user}/debloquer', [AdminMerchantController::class, 'unblock'])->name('admin.merchants.unblock');
        Route::post('/marchands/{user}/renommer', [AdminMerchantController::class, 'rename'])->name('admin.merchants.rename');
        Route::post('/marchands/{user}/ajuster', [AdminMerchantController::class, 'adjust'])->name('admin.merchants.adjust');
        Route::post('/marchands/{user}/note', [AdminMerchantController::class, 'note'])->name('admin.merchants.note');
        Route::post('/marchands/{user}/incarner', [AdminMerchantController::class, 'impersonate'])->name('admin.merchants.impersonate');
        // Le sceau doré : l'entreprise est partenaire de Tchin.
        Route::post('/marchands/{user}/partenaire', [AdminMerchantController::class, 'partner'])->name('admin.merchants.partner');
        Route::post('/marchands/{user}/frais', [AdminMerchantController::class, 'frais'])->name('admin.merchants.frais');
        Route::post('/marchands/{user}/username', [AdminMerchantController::class, 'username'])->name('admin.merchants.username');
        // Les sept photos de profil proposées aux marchands.
        Route::get('/avatars', [\App\Http\Controllers\Admin\AvatarsController::class, 'edit'])->name('admin.avatars');
        Route::post('/avatars', [\App\Http\Controllers\Admin\AvatarsController::class, 'update'])->name('admin.avatars.update');
        Route::post('/avatars/vider', [\App\Http\Controllers\Admin\AvatarsController::class, 'destroy'])->name('admin.avatars.destroy');
        // Les bannières des partenaires, sous la carte de solde de l'accueil.
        Route::get('/bannieres', [\App\Http\Controllers\Admin\BannieresController::class, 'index'])->name('admin.bannieres');
        Route::post('/bannieres', [\App\Http\Controllers\Admin\BannieresController::class, 'store'])->name('admin.bannieres.store');
        Route::post('/bannieres/{banniere}', [\App\Http\Controllers\Admin\BannieresController::class, 'update'])->whereNumber('banniere')->name('admin.bannieres.update');
        Route::post('/bannieres/{banniere}/basculer', [\App\Http\Controllers\Admin\BannieresController::class, 'basculer'])->whereNumber('banniere')->name('admin.bannieres.basculer');
        Route::post('/bannieres/{banniere}/deplacer', [\App\Http\Controllers\Admin\BannieresController::class, 'deplacer'])->whereNumber('banniere')->name('admin.bannieres.deplacer');
        Route::post('/bannieres/{banniere}/supprimer', [\App\Http\Controllers\Admin\BannieresController::class, 'destroy'])->whereNumber('banniere')->name('admin.bannieres.destroy');

        // Outils : recherche unique et exports CSV.
        Route::get('/recherche', [\App\Http\Controllers\Admin\ToolsController::class, 'search'])->name('admin.search');
        Route::get('/export/marchands', [\App\Http\Controllers\Admin\ToolsController::class, 'exportMerchants'])->name('admin.export.merchants');
        Route::get('/export/transactions', [\App\Http\Controllers\Admin\ToolsController::class, 'exportTransactions'])->name('admin.export.transactions');
        Route::get('/export/clients', [\App\Http\Controllers\Admin\ToolsController::class, 'exportClients'])->name('admin.export.clients');

        // Le dessous de la plateforme : base, machine, sauvegardes.
        Route::get('/base', [\App\Http\Controllers\Admin\SystemController::class, 'database'])->name('admin.db');
        Route::get('/base/{table}', [\App\Http\Controllers\Admin\SystemController::class, 'table'])->name('admin.db.table');
        Route::get('/base/{table}/export', [\App\Http\Controllers\Admin\SystemController::class, 'exportTable'])->name('admin.db.export');
        Route::post('/base/{table}/vider', [\App\Http\Controllers\Admin\SystemController::class, 'truncate'])->name('admin.db.truncate');

        Route::get('/sante', [\App\Http\Controllers\Admin\SystemController::class, 'health'])->name('admin.health');
        Route::post('/sante/entretien', [\App\Http\Controllers\Admin\SystemController::class, 'maintenance'])->name('admin.system.maintenance');

        Route::get('/sauvegardes', [\App\Http\Controllers\Admin\SystemController::class, 'backups'])->name('admin.backups');
        Route::get('/sauvegardes/telecharger', [\App\Http\Controllers\Admin\SystemController::class, 'backupDownload'])->name('admin.backups.download');
        Route::post('/sauvegardes/creer', [\App\Http\Controllers\Admin\SystemController::class, 'backupCreate'])->name('admin.backups.create');
        Route::post('/sauvegardes/supprimer', [\App\Http\Controllers\Admin\SystemController::class, 'backupDelete'])->name('admin.backups.delete');

        Route::get('/transactions', [AdminTransactionController::class, 'index'])->name('admin.transactions');

        Route::get('/operateurs', [AdminOperatorController::class, 'index'])->name('admin.operators');
        Route::post('/operateurs/basculer', [AdminOperatorController::class, 'toggle'])->name('admin.operators.toggle');

        Route::get('/tresorerie', [AdminTreasuryController::class, 'index'])->name('admin.treasury');
        Route::post('/tresorerie/transferer', [AdminTreasuryController::class, 'rebalance'])->name('admin.treasury.rebalance');
        Route::post('/tresorerie/reconcilier', [AdminTreasuryController::class, 'reconcile'])->name('admin.treasury.reconcile');

        Route::get('/apps', [AdminApiAppController::class, 'index'])->name('admin.apps');
        Route::post('/apps/{app}/revoquer', [AdminApiAppController::class, 'revoke'])->name('admin.apps.revoke');

        Route::get('/liens', [AdminLinkController::class, 'index'])->name('admin.links');
        Route::post('/liens/{link}/basculer', [AdminLinkController::class, 'toggle'])->name('admin.links.toggle');
        // La vidéo YouTube « créer un lien de paiement » (18 oct. 2026) : vide = bouton grisé chez le marchand.
        Route::post('/liens/youtube', function (\Illuminate\Http\Request $r) {
            $url = trim((string) $r->input('youtube'));
            if ($url !== '' && ! preg_match('#^https://(www\.|m\.)?(youtube\.com|youtu\.be)/#i', $url)) {
                return back()->withErrors(['youtube' => 'Mettez un lien youtube.com ou youtu.be.']);
            }
            \App\Models\Setting::put('liens_youtube', $url !== '' ? $url : null);

            return back()->with('ok', $url !== '' ? 'Vidéo enregistrée.' : 'Vidéo retirée.');
        })->name('admin.links.youtube');
        // Les relances et les remises des liens de paiement (18 oct. 2026).
        Route::post('/liens/relances', function (\Illuminate\Http\Request $r) {
            $d = $r->validate(['taux' => 'required|numeric|min:0.25|max:0.5', 'budget' => 'required|integer|min:0|max:10000000']);
            \App\Models\Setting::put('relances_actives', $r->boolean('actives'));
            \App\Models\Setting::put('relances_remises', $r->boolean('remises'));
            \App\Models\Setting::put('relances_taux', (float) $d['taux']);
            \App\Models\Setting::put('relances_budget', (int) $d['budget']);

            return back()->with('ok', 'Relances enregistrées.');
        })->name('admin.links.relances');
        // Letou (OpenAI) dans le paiement et les rapports (18 oct. 2026). La clé n'est jamais réaffichée.
        Route::post('/liens/letou', function (\Illuminate\Http\Request $r) {
            $d = $r->validate(['cle' => 'nullable|string|max:300', 'modele' => 'nullable|string|max:60', 'modele_rapport' => 'nullable|string|max:60']);
            if (filled($d['cle'] ?? null)) {
                \App\Models\Setting::putSecret('openai_cle', trim($d['cle']));
            }
            if ($r->boolean('effacer')) {
                \App\Models\Setting::putSecret('openai_cle', null);
            }
            \App\Models\Setting::put('letou_paiement', $r->boolean('actif'));
            \App\Models\Setting::put('letou_modele', trim((string) ($d['modele'] ?? '')) ?: null);
            \App\Models\Setting::put('letou_modele_rapport', trim((string) ($d['modele_rapport'] ?? '')) ?: null);

            return back()->with('ok', 'Letou enregistré.');
        })->name('admin.links.letou');


        Route::get('/clients', [AdminClientController::class, 'index'])->name('admin.clients');
        Route::post('/clients/email', [AdminClientController::class, 'email'])->name('admin.clients.email');

        // Écrire aux MARCHANDS (à ne pas confondre avec /clients/email, qui écrit aux payeurs).
        Route::get('/diffusion', [AdminDiffusionController::class, 'index'])->name('admin.diffusion');
        Route::post('/diffusion', [AdminDiffusionController::class, 'send'])->name('admin.diffusion.send');

        // Envois d'argent publics. « relancer » rejoue le versement d'une
        // operation encaissee mais non versee ; « rembourser » clot le dossier
        // quand l'argent est rendu a la main.
        Route::get('/envois', [AdminEnvoiController::class, 'index'])->name('admin.envois');
        Route::get('/envois/export', [AdminEnvoiController::class, 'export'])->name('admin.envois.export');
        // Apres /export, sinon « export » serait pris pour un identifiant d'envoi.
        Route::get('/envois/{envoi}', [AdminEnvoiController::class, 'show'])->name('admin.envois.show');
        Route::post('/envois/{envoi}/relancer', [AdminEnvoiController::class, 'relancer'])->name('admin.envois.relancer');
        Route::post('/envois/{envoi}/rembourser', [AdminEnvoiController::class, 'rembourser'])->name('admin.envois.rembourser');
        Route::post('/envois/{envoi}/marquer-rembourse', [AdminEnvoiController::class, 'marquerRembourse'])->name('admin.envois.marquer');

        Route::get('/moyens', [\App\Http\Controllers\Admin\PaymentMethodController::class, 'index'])->name('admin.methods');
        Route::post('/moyens', [\App\Http\Controllers\Admin\PaymentMethodController::class, 'store'])->name('admin.methods.store');
        Route::post('/moyens/type', [\App\Http\Controllers\Admin\PaymentMethodController::class, 'type'])->name('admin.methods.type');
        Route::post('/moyens/transferts', [\App\Http\Controllers\Admin\PaymentMethodController::class, 'transferts'])->name('admin.methods.transfers');
        Route::post('/moyens/{methode}/basculer', [\App\Http\Controllers\Admin\PaymentMethodController::class, 'toggle'])->name('admin.methods.toggle');
        Route::post('/moyens/{methode}/supprimer', [\App\Http\Controllers\Admin\PaymentMethodController::class, 'destroy'])->name('admin.methods.destroy');
        Route::post('/moyens/{methode}/tarifs', [\App\Http\Controllers\Admin\PaymentMethodController::class, 'tarifs'])->name('admin.methods.fees');

        Route::get('/confiance', [\App\Http\Controllers\Admin\TrustController::class, 'edit'])->name('admin.trust');
        Route::post('/confiance', [\App\Http\Controllers\Admin\TrustController::class, 'update'])->name('admin.trust.update');
        Route::post('/confiance/retirer', [\App\Http\Controllers\Admin\TrustController::class, 'destroy'])->name('admin.trust.destroy');
        // Les images des cartes de l'accueil (17 oct. 2026).
        // Les images des méga-menus de l'en-tête (17 oct. 2026).
        Route::get('/menu', [\App\Http\Controllers\Admin\MenuController::class, 'edit'])->name('admin.menu');
        Route::post('/menu', [\App\Http\Controllers\Admin\MenuController::class, 'update'])->name('admin.menu.update');
        Route::post('/menu/retirer', [\App\Http\Controllers\Admin\MenuController::class, 'destroy'])->name('admin.menu.destroy');
        Route::get('/accueil', [\App\Http\Controllers\Admin\AccueilController::class, 'edit'])->name('admin.accueil');
        Route::post('/accueil', [\App\Http\Controllers\Admin\AccueilController::class, 'update'])->name('admin.accueil.update');
        Route::post('/accueil/retirer', [\App\Http\Controllers\Admin\AccueilController::class, 'destroy'])->name('admin.accueil.destroy');

        Route::get('/reseaux', [\App\Http\Controllers\Admin\SocialController::class, 'edit'])->name('admin.social');
        Route::post('/reseaux', [\App\Http\Controllers\Admin\SocialController::class, 'update'])->name('admin.social.update');

        // Les demandes déposées par Letou : déblocages, changements d'identité (3 nov. 2026).
        Route::get('/demandes', [\App\Http\Controllers\Admin\DemandesCompteController::class, 'index'])->name('admin.demandes');
        Route::get('/demandes/{demande}', [\App\Http\Controllers\Admin\DemandesCompteController::class, 'show'])->whereNumber('demande')->name('admin.demandes.show');
        Route::post('/demandes/{demande}/accepter', [\App\Http\Controllers\Admin\DemandesCompteController::class, 'accepter'])->whereNumber('demande')->name('admin.demandes.accepter');
        Route::post('/demandes/{demande}/refuser', [\App\Http\Controllers\Admin\DemandesCompteController::class, 'refuser'])->whereNumber('demande')->name('admin.demandes.refuser');
        Route::get('/demandes/{demande}/pieces/{piece}', [\App\Http\Controllers\Admin\DemandesCompteController::class, 'piece'])->whereNumber('demande')->whereNumber('piece')->name('admin.demandes.piece');
        Route::get('/locaux', [\App\Http\Controllers\Admin\LocauxController::class, 'edit'])->name('admin.locaux');
        Route::post('/locaux', [\App\Http\Controllers\Admin\LocauxController::class, 'update'])->name('admin.locaux.update');

        Route::get('/faq', [\App\Http\Controllers\Admin\FaqController::class, 'index'])->name('admin.faq');
        Route::post('/faq', [\App\Http\Controllers\Admin\FaqController::class, 'store'])->name('admin.faq.store');
        Route::post('/faq/{faq}', [\App\Http\Controllers\Admin\FaqController::class, 'update'])->name('admin.faq.update');
        Route::post('/faq/{faq}/deplacer', [\App\Http\Controllers\Admin\FaqController::class, 'move'])->name('admin.faq.move');
        Route::post('/faq/{faq}/supprimer', [\App\Http\Controllers\Admin\FaqController::class, 'destroy'])->name('admin.faq.destroy');

        Route::get('/neobanque', [\App\Http\Controllers\Admin\NeobanqueController::class, 'edit'])->name('admin.neobanque');
        // Les annuaires d'IA (1er nov. 2026) : compte de relecture, jeton de vérification d'OpenAI.
        Route::get('/annuaires', [\App\Http\Controllers\Admin\AnnuairesController::class, 'edit'])->name('admin.annuaires');
        Route::post('/annuaires/creer', [\App\Http\Controllers\Admin\AnnuairesController::class, 'creer'])->name('admin.annuaires.creer');
        Route::post('/annuaires/mdp', [\App\Http\Controllers\Admin\AnnuairesController::class, 'motDePasse'])->name('admin.annuaires.mdp');
        Route::post('/annuaires/fermer', [\App\Http\Controllers\Admin\AnnuairesController::class, 'fermer'])->name('admin.annuaires.fermer');
        Route::post('/annuaires/jeton', [\App\Http\Controllers\Admin\AnnuairesController::class, 'jeton'])->name('admin.annuaires.jeton');
        // Les IA (1er nov. 2026) : traces, évaluations, routeur et cache de Letou.
        Route::get('/ia', [\App\Http\Controllers\Admin\IaController::class, 'index'])->name('admin.ia');
        Route::redirect('/ai', '/wintg/ia');
        Route::post('/ia/reglages', [\App\Http\Controllers\Admin\IaController::class, 'reglages'])->name('admin.ia.reglages');
        Route::post('/ia/evaluer', [\App\Http\Controllers\Admin\IaController::class, 'evaluer'])->name('admin.ia.evaluer');
        // Letou (21 oct. 2026) : ses ressources d'étude et ses réglages.
        // Wintg Académie (24 oct. 2026) : les formations.
        Route::get('/academie', [\App\Http\Controllers\Admin\FormationController::class, 'index'])->name('admin.academie');
        Route::post('/academie', [\App\Http\Controllers\Admin\FormationController::class, 'enregistrer'])->name('admin.academie.ajouter');
        Route::post('/academie/{formation}', [\App\Http\Controllers\Admin\FormationController::class, 'enregistrer'])->whereNumber('formation')->name('admin.academie.modifier');
        Route::get('/academie/{formation}/lecons', [\App\Http\Controllers\Admin\FormationLeconController::class, 'index'])->whereNumber('formation')->name('admin.academie.lecons');
        Route::post('/academie/{formation}/lecons', [\App\Http\Controllers\Admin\FormationLeconController::class, 'enregistrer'])->whereNumber('formation')->name('admin.academie.lecon.ajouter');
        Route::post('/academie/{formation}/lecons/{lecon}', [\App\Http\Controllers\Admin\FormationLeconController::class, 'enregistrer'])->whereNumber(['formation', 'lecon'])->name('admin.academie.lecon.modifier');
        Route::post('/academie/{formation}/lecons/{lecon}/supprimer', [\App\Http\Controllers\Admin\FormationLeconController::class, 'supprimer'])->whereNumber(['formation', 'lecon'])->name('admin.academie.lecon.supprimer');
        Route::post('/academie/{formation}/lecons/{lecon}/deplacer', [\App\Http\Controllers\Admin\FormationLeconController::class, 'deplacer'])->whereNumber(['formation', 'lecon'])->name('admin.academie.lecon.deplacer');
        Route::post('/academie/{formation}/media', [\App\Http\Controllers\Admin\FormationLeconController::class, 'media'])->whereNumber('formation')->name('admin.academie.media');
        Route::post('/academie/{formation}/supprimer', [\App\Http\Controllers\Admin\FormationController::class, 'supprimer'])->whereNumber('formation')->name('admin.academie.supprimer');
        Route::get('/letou', [\App\Http\Controllers\Admin\LetouController::class, 'index'])->name('admin.letou');
        Route::post('/letou/reglages', [\App\Http\Controllers\Admin\LetouController::class, 'reglages'])->name('admin.letou.reglages');
        Route::post('/letou/eleven', [\App\Http\Controllers\Admin\LetouController::class, 'eleven'])->name('admin.letou.eleven');
        Route::post('/letou/ressources', [\App\Http\Controllers\Admin\LetouController::class, 'ajouter'])->name('admin.letou.ajouter');
        Route::post('/letou/ressources/{r}', [\App\Http\Controllers\Admin\LetouController::class, 'modifier'])->whereNumber('r')->name('admin.letou.modifier');
        Route::post('/letou/ressources/{r}/supprimer', [\App\Http\Controllers\Admin\LetouController::class, 'supprimer'])->whereNumber('r')->name('admin.letou.supprimer');
        Route::post('/neobanque', [\App\Http\Controllers\Admin\NeobanqueController::class, 'update'])->name('admin.neobanque.update');

        Route::get('/identite', [IdentityController::class, 'edit'])->name('admin.identity');
        Route::post('/identite', [IdentityController::class, 'update'])->name('admin.identity.update');
        Route::get('/parametres', [SettingsController::class, 'edit'])->name('admin.settings');
        Route::post('/parametres', [SettingsController::class, 'update'])->name('admin.settings.update');
        Route::post('/parametres/cle-tron', [SettingsController::class, 'cleTron'])->middleware('throttle:5,1')->name('admin.settings.cle_tron');
        Route::post('/parametres/cle-tron/retirer', [SettingsController::class, 'retirerCleTron'])->name('admin.settings.cle_tron.retirer');
        // Les clés des portefeuilles BNB et Solana principaux (retraits automatiques, 30 sept. 2026).
        // L'adresse du portefeuille principal de chaque réseau (17 oct. 2026).
        Route::post('/parametres/adresse/{reseau}', [SettingsController::class, 'adressePrincipale'])->whereIn('reseau', ['tron', 'bsc', 'sol', 'ton'])->middleware('throttle:10,1,admin.settings.adresse')->name('admin.settings.adresse');
        Route::post('/parametres/cle-chaine/{reseau}', [SettingsController::class, 'cleChaine'])->whereIn('reseau', ['bsc', 'sol', 'ton'])->middleware('throttle:5,1,admin.settings.cle_chaine')->name('admin.settings.cle_chaine');
        Route::post('/parametres/cle-chaine/{reseau}/retirer', [SettingsController::class, 'retirerCleChaine'])->whereIn('reseau', ['bsc', 'sol', 'ton'])->name('admin.settings.cle_chaine.retirer');

        Route::get('/administrateurs', [AdminAdminUserController::class, 'index'])->name('admin.admins');
        Route::post('/administrateurs', [AdminAdminUserController::class, 'store'])->name('admin.admins.store');
        Route::post('/administrateurs/{admin}/motdepasse', [AdminAdminUserController::class, 'password'])->name('admin.admins.password');
        Route::post('/administrateurs/{admin}/supprimer', [AdminAdminUserController::class, 'destroy'])->name('admin.admins.destroy');

        Route::get('/verifications', [KycReviewController::class, 'index'])->name('admin.kyc');
        Route::get('/verifications/{kyc}', [KycReviewController::class, 'show'])->name('admin.kyc.show');
        Route::get('/verifications/{kyc}/fichier/{type}', [KycReviewController::class, 'file'])->name('admin.kyc.file');
        Route::post('/verifications/{kyc}/approuver', [KycReviewController::class, 'approve'])->name('admin.kyc.approve');
        Route::post('/verifications/{kyc}/rejeter', [KycReviewController::class, 'reject'])->name('admin.kyc.reject');
        Route::post('/verifications-automatiques', [KycReviewController::class, 'automatique'])->name('admin.kyc.auto');
    });
});

/*
|--------------------------------------------------------------------------
| Connexion partagée avec les plateformes du groupe
|--------------------------------------------------------------------------
| Kiakou n'a pas de comptes à lui : ses marchands sont des comptes Tchin.
| /sso rend un jeton au visiteur déjà connecté ici ; les deux routes d'API
| servent au cas contraire, appelées de serveur à serveur avec la clé
| partagée (jamais depuis un navigateur).
*/

Route::get('/sso', [PartnerAuthController::class, 'sso'])->name('partner.sso');
Route::get('/sso/poser', [\App\Http\Controllers\AcademieController::class, 'poser'])->middleware('throttle:20,1,sso.poser')->name('academie.poser');

Route::middleware(['partner', 'throttle:30,1'])->prefix('api/partner')->group(function () {
    Route::post('/otp/request', [PartnerAuthController::class, 'request'])->name('partner.otp.request');
    Route::post('/otp/verify', [PartnerAuthController::class, 'verify'])->name('partner.otp.verify');
});

// Shopify (4 nov. 2026) : l'app « Tchin » de Shopify et le paiement des commandes (App\Services\Shopify).
Route::prefix('shopify')->group(function () {
    Route::get('/app', [\App\Http\Controllers\ShopifyController::class, 'app'])->middleware('throttle:60,1,shopify.app')->name('shopify.app');
    Route::get('/retour', [\App\Http\Controllers\ShopifyController::class, 'retour'])->middleware('throttle:30,1,shopify.retour')->name('shopify.retour');
    Route::post('/webhooks', [\App\Http\Controllers\ShopifyController::class, 'webhooks'])->middleware('throttle:600,1,shopify.webhooks')->name('shopify.webhooks');
    Route::get('/payer', [\App\Http\Controllers\ShopifyController::class, 'payer'])->middleware('throttle:30,1,shopify.payer')->name('shopify.payer');
    Route::get('/merci', [\App\Http\Controllers\ShopifyController::class, 'merci'])->middleware('throttle:30,1,shopify.merci')->name('shopify.merci');
    Route::get('/etat', [\App\Http\Controllers\ShopifyController::class, 'etat'])->middleware('throttle:120,1,shopify.etat')->name('shopify.etat');
    Route::post('/tchin', [\App\Http\Controllers\ShopifyController::class, 'tchin'])->middleware('throttle:600,1,shopify.tchin')->name('shopify.tchin');
    // L'app officielle (Payments Partner) : appelées par Shopify (mTLS), et le retour du client.
    Route::post('/paiements/session', [\App\Http\Controllers\ShopifyController::class, 'paiementSession'])->middleware('throttle:600,1,shopify.paiements.session')->name('shopify.paiements.session');
    Route::post('/paiements/remboursement', [\App\Http\Controllers\ShopifyController::class, 'remboursementSession'])->middleware('throttle:300,1,shopify.paiements.remboursement')->name('shopify.paiements.remboursement');
    Route::get('/paiements/retour/{jeton}', [\App\Http\Controllers\ShopifyController::class, 'paiementRetour'])->where('jeton', '[A-Za-z0-9]{40}')->middleware('throttle:60,1,shopify.paiements.retour')->name('shopify.paiements.retour');
});
Route::middleware(['auth', 'notblocked'])->group(function () {
    Route::get('/shopify', [\App\Http\Controllers\ShopifyController::class, 'page'])->name('shopify');
    Route::post('/shopify/relier', [\App\Http\Controllers\ShopifyController::class, 'relier'])->middleware('throttle:10,1,shopify.relier')->name('shopify.relier');
    Route::post('/shopify/demande', [\App\Http\Controllers\ShopifyController::class, 'demande'])->middleware('throttle:6,10,shopify.demande')->name('shopify.demande');
    Route::post('/shopify/demandes/{demande}/modifier', [\App\Http\Controllers\ShopifyController::class, 'demandeModifier'])->whereNumber('demande')->middleware('throttle:20,1,shopify.demande.modifier')->name('shopify.demande.modifier');
    Route::post('/shopify/demandes/{demande}/annuler', [\App\Http\Controllers\ShopifyController::class, 'demandeAnnuler'])->whereNumber('demande')->middleware('throttle:20,1,shopify.demande.annuler')->name('shopify.demande.annuler');
    Route::post('/shopify/{boutique}/reglages', [\App\Http\Controllers\ShopifyController::class, 'reglages'])->whereNumber('boutique')->middleware('throttle:20,1,shopify.reglages')->name('shopify.reglages');
    Route::post('/shopify/{boutique}/retirer', [\App\Http\Controllers\ShopifyController::class, 'retirer'])->whereNumber('boutique')->middleware('throttle:10,1,shopify.retirer')->name('shopify.retirer');
});
