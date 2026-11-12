<?php

use App\Http\Controllers\AdministrateurController;
use App\Http\Controllers\ClaudeController;
use App\Http\Controllers\CompteController;
use App\Http\Controllers\ConnexionController;
use App\Http\Controllers\DnsController;
use App\Http\Controllers\HttpdController;
use App\Http\Controllers\IpController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\MultiServeurController;
use App\Http\Controllers\PhpController;
use App\Http\Controllers\SslController;
use App\Http\Controllers\ReglagesController;
use App\Http\Controllers\ServeursNomsController;
use App\Http\Controllers\TableauController;
use Illuminate\Support\Facades\Route;

// wintg.org = la page de connexion, rien d'autre sans compte.
Route::get('/', [ConnexionController::class, 'afficher'])->name('connexion');
Route::post('/connexion', [ConnexionController::class, 'connecter'])
    ->middleware('throttle:30,1,connexion-envoi')->name('connexion.envoyer');

Route::middleware(['auth', 'session.limitee'])->group(function () {
    Route::post('/deconnexion', [ConnexionController::class, 'deconnecter'])->name('deconnexion');

    Route::get('/tableau', [TableauController::class, 'afficher'])->name('tableau');
    Route::get('/tableau/contenu', [TableauController::class, 'contenu'])->middleware('throttle:120,1,tableau-contenu')->name('tableau.contenu');

    Route::get('/administrateurs', [AdministrateurController::class, 'index'])->name('admins');
    Route::post('/administrateurs', [AdministrateurController::class, 'ajouter'])
        ->middleware('throttle:20,1,admins-ajout')->name('admins.ajouter');
    Route::post('/administrateurs/{user}/basculer', [AdministrateurController::class, 'basculer'])->name('admins.basculer');
    Route::delete('/administrateurs/{user}', [AdministrateurController::class, 'supprimer'])->name('admins.supprimer');

    Route::get('/httpd', [HttpdController::class, 'index'])->name('httpd');
    Route::get('/httpd/{site}', [HttpdController::class, 'afficher'])->where('site', '[a-z0-9][a-z0-9.-]*')->name('httpd.site');
    Route::post('/httpd/{site}', [HttpdController::class, 'enregistrer'])->where('site', '[a-z0-9][a-z0-9.-]*')
        ->middleware('throttle:20,1,httpd')->name('httpd.enregistrer');
    Route::post('/httpd/{site}/versions/{version}', [HttpdController::class, 'restaurer'])
        ->where(['site' => '[a-z0-9][a-z0-9.-]*', 'version' => '\d{8}-\d{6}'])->middleware('throttle:20,1,httpd')->name('httpd.restaurer');
    Route::get('/dns', [DnsController::class, 'index'])->name('dns');
    Route::get('/dns/{domaine}', [DnsController::class, 'afficher'])->where('domaine', '[a-z0-9][a-z0-9.-]*\.[a-z0-9-]+')->name('dns.domaine');
    Route::middleware('throttle:30,1,dns')->group(function () {
        Route::post('/dns/{domaine}/enregistrements', [DnsController::class, 'enregistrer'])->where('domaine', '[a-z0-9][a-z0-9.-]*\.[a-z0-9-]+')->name('dns.enregistrer');
        Route::post('/dns/{domaine}/ce-serveur', [DnsController::class, 'ceServeur'])->where('domaine', '[a-z0-9][a-z0-9.-]*\.[a-z0-9-]+')->name('dns.ceServeur');
        Route::post('/dns/{domaine}/supprimer', [DnsController::class, 'supprimer'])->where('domaine', '[a-z0-9][a-z0-9.-]*\.[a-z0-9-]+')->name('dns.supprimer');
        Route::post('/dns/{domaine}/sauvegardes/{id}', [DnsController::class, 'restaurer'])->where(['domaine' => '[a-z0-9][a-z0-9.-]*\.[a-z0-9-]+', 'id' => '[0-9]+'])->name('dns.restaurer');
    });
    Route::get('/serveurs-de-noms', [ServeursNomsController::class, 'index'])->name('ns');
    Route::post('/serveurs-de-noms/copier', [ServeursNomsController::class, 'copier'])->middleware('throttle:6,1,ns-copie')->name('ns.copier');
    Route::post('/serveurs-de-noms/{domaine}', [ServeursNomsController::class, 'modifier'])->where('domaine', '[a-z0-9][a-z0-9.-]*\.[a-z0-9-]+')
        ->middleware('throttle:20,1,ns')->name('ns.modifier');
    Route::get('/php', [PhpController::class, 'index'])->name('php');
    Route::get('/php/tache', [PhpController::class, 'tache'])->name('php.tache');
    Route::get('/php/{version}/ini/{sapi}', [PhpController::class, 'fichier'])->where(['version' => '\d\.\d', 'sapi' => 'fpm|cli'])->name('php.fichier');
    Route::middleware('throttle:30,1,php')->group(function () {
        Route::post('/php/reglages', [PhpController::class, 'reglages'])->name('php.reglages');
        Route::post('/php/{version}/{action}', [PhpController::class, 'version'])->where(['version' => '\d\.\d', 'action' => 'installer|mettre-a-jour|retirer'])->name('php.version');
        Route::post('/php/{version}/extensions', [PhpController::class, 'extension'])->where('version', '\d\.\d')->name('php.extension');
        Route::post('/php/{version}/modules/{nom}', [PhpController::class, 'module'])->where(['version' => '\d\.\d', 'nom' => '[a-z0-9_-]+'])->name('php.module');
        Route::post('/php/{version}/ini/{sapi}', [PhpController::class, 'enregistrerFichier'])->where(['version' => '\d\.\d', 'sapi' => 'fpm|cli'])->name('php.fichier.enregistrer');
        Route::post('/php/{version}/ini/{sapi}/versions/{id}', [PhpController::class, 'remettreFichier'])->where(['version' => '\d\.\d', 'sapi' => 'fpm|cli', 'id' => '\d{8}-\d{6}'])->name('php.fichier.remettre');
        Route::post('/php/{version}/reserves/{nom}', [PhpController::class, 'reserve'])->where(['version' => '\d\.\d', 'nom' => '[a-z0-9_.-]+'])->name('php.reserve');
    });
    Route::get('/multi-serveur', [MultiServeurController::class, 'index'])->name('multi');
    Route::middleware('throttle:20,1,multi')->group(function () {
        Route::post('/multi-serveur', [MultiServeurController::class, 'ajouter'])->name('multi.ajouter');
        Route::post('/multi-serveur/{id}/zones', [MultiServeurController::class, 'basculer'])->where('id', '[a-z0-9]{10}')->name('multi.basculer');
        Route::delete('/multi-serveur/{id}', [MultiServeurController::class, 'retirer'])->where('id', '[a-z0-9]{10}')->name('multi.retirer');
    });
    // Certificats SSL (sites), certificat TLS du serveur, security.txt
    Route::get('/ssl', [SslController::class, 'index'])->name('ssl');
    Route::get('/tls', [SslController::class, 'serveur'])->name('ssl.serveur');
    Route::get('/security-txt', [SslController::class, 'securite'])->name('ssl.securite');
    Route::middleware('throttle:20,1,ssl')->group(function () {
        Route::post('/ssl/renouveler', [SslController::class, 'renouveler'])->name('ssl.renouveler');
        Route::post('/ssl/demander', [SslController::class, 'demander'])->name('ssl.demander');
        Route::post('/ssl/sites/{site}/perso', [SslController::class, 'perso'])->where('site', '[a-z0-9][a-z0-9.-]*')->name('ssl.perso');
        Route::post('/ssl/sites/{site}/automatique', [SslController::class, 'automatique'])->where('site', '[a-z0-9][a-z0-9.-]*')->name('ssl.automatique');
        Route::post('/tls/unifier', [SslController::class, 'unifier'])->name('ssl.serveur.unifier');
        Route::post('/tls/protocoles', [SslController::class, 'protocoles'])->name('ssl.serveur.protocoles');
        Route::post('/security-txt', [SslController::class, 'enregistrerSecurite'])->name('ssl.securite.enregistrer');
        Route::post('/security-txt/retirer', [SslController::class, 'retirerSecurite'])->name('ssl.securite.retirer');
    });
    // Pages à module (docs/MODULES.md) : chacune a son fichier de routes dans routes/pages/
    Route::get('/module/{cle}/tache', [ModuleController::class, 'tache'])->where('cle', '[a-z][a-z0-9_]{1,40}')->name('module.tache');
    foreach (glob(base_path('routes/pages/*.php')) ?: [] as $fichierPage) {
        require $fichierPage;
    }
    Route::get('/ip', [IpController::class, 'index'])->name('ip');
    Route::middleware('throttle:30,1,ip')->group(function () {
        Route::post('/ip/nom-inverse/{version}', [IpController::class, 'nomInverse'])->where('version', '4|6')->name('ip.nomInverse');
        Route::post('/ip/bloquer', [IpController::class, 'bloquer'])->name('ip.bloquer');
        Route::post('/ip/debloquer', [IpController::class, 'debloquer'])->name('ip.debloquer');
        Route::post('/ip/confiance', [IpController::class, 'ajouterConfiance'])->name('ip.confiance');
        Route::post('/ip/confiance/retirer', [IpController::class, 'retirerConfiance'])->name('ip.confiance.retirer');
    });
    Route::get('/reglages/{page?}', [ReglagesController::class, 'afficher'])->where('page', '[a-z]+')->name('reglages');
    Route::post('/reglages/{groupe}', [ReglagesController::class, 'enregistrer'])->where('groupe', '[a-z-]+')
        ->middleware('throttle:20,1,reglages')->name('reglages.enregistrer');

    Route::get('/compte', [CompteController::class, 'afficher'])->name('compte');
    Route::post('/compte/mot-de-passe', [CompteController::class, 'motDePasse'])
        ->middleware('throttle:10,1,compte-mdp')->name('compte.mdp');
    Route::post('/compte/profil', [CompteController::class, 'profil'])->middleware('throttle:10,1,compte-profil')->name('compte.profil');
    Route::delete('/compte/sessions', [CompteController::class, 'fermerAutres'])->middleware('throttle:10,1,compte-sessions')->name('compte.sessions.autres');
    Route::delete('/compte/sessions/{cle}', [CompteController::class, 'fermerSession'])->where('cle', '[a-f0-9]{24}')->middleware('throttle:20,1,compte-session')->name('compte.sessions.fermer');

    // Le volet Claude (une discussion partagée par tous les administrateurs)
    Route::prefix('claude')->name('claude.')->controller(ClaudeController::class)->group(function () {
        Route::get('/fil', 'fil')->middleware('throttle:240,1,claude-fil')->name('fil');
        Route::post('/message', 'envoyer')->middleware('throttle:30,1,claude-message')->name('envoyer');
        Route::post('/decision', 'decision')->middleware('throttle:60,1,claude-decision')->name('decision');
        Route::post('/arreter', 'arreter')->middleware('throttle:20,1,claude-arret')->name('arreter');
        Route::post('/reglages', 'reglages')->middleware('throttle:30,1,claude-reglages')->name('reglages');
        Route::get('/modeles', 'modeles')->middleware('throttle:30,1,claude-modeles')->name('modeles');
        Route::get('/utilisation', 'utilisation')->middleware('throttle:30,1,claude-utilisation')->name('utilisation');
        Route::get('/taches', 'taches')->middleware('throttle:60,1,claude-taches')->name('taches');
        Route::post('/taches/arreter', 'arreterTache')->middleware('throttle:10,1,claude-tache-arret')->name('taches.arreter');
        Route::post('/taches/{id}', 'modifierTache')->where('id', '[a-z0-9-]+')->middleware('throttle:30,1,claude-tache')->name('taches.modifier');
        Route::post('/taches/{id}/lancer', 'lancerTache')->where('id', '[a-z0-9-]+')->middleware('throttle:10,1,claude-tache-lancer')->name('taches.lancer');
        Route::get('/memoire', 'memoire')->middleware('throttle:30,1,claude-memoire')->name('memoire');
        Route::post('/memoire', 'genererMemoire')->middleware('throttle:5,1,claude-memoire-gen')->name('memoire.generer');
        Route::get('/connecteurs', 'connecteurs')->middleware('throttle:30,1,claude-connecteurs')->name('connecteurs');
        Route::post('/jetons', 'poserJeton')->middleware('throttle:10,1,claude-jetons')->name('jetons');
        Route::get('/fichier/{id}', 'fichier')->where('id', '.+')->middleware('throttle:300,1,claude-fichier')->name('fichier');
        Route::get('/image/{nom}', 'image')->middleware('throttle:300,1,claude-image')->name('image');
    });
});
