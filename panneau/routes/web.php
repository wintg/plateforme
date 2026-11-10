<?php

use App\Http\Controllers\AdministrateurController;
use App\Http\Controllers\CompteController;
use App\Http\Controllers\ConnexionController;
use App\Http\Controllers\TableauController;
use Illuminate\Support\Facades\Route;

// wintg.org = la page de connexion, rien d'autre sans compte.
Route::get('/', [ConnexionController::class, 'afficher'])->name('connexion');
Route::get('/etat', [ConnexionController::class, 'etat'])->middleware('throttle:20,1,etat')->name('etat');
Route::post('/connexion', [ConnexionController::class, 'connecter'])
    ->middleware('throttle:30,1,connexion-envoi')->name('connexion.envoyer');

Route::middleware(['auth', 'session.limitee'])->group(function () {
    Route::post('/deconnexion', [ConnexionController::class, 'deconnecter'])->name('deconnexion');

    Route::get('/tableau', [TableauController::class, 'afficher'])->name('tableau');

    Route::get('/administrateurs', [AdministrateurController::class, 'index'])->name('admins');
    Route::post('/administrateurs', [AdministrateurController::class, 'ajouter'])
        ->middleware('throttle:20,1,admins-ajout')->name('admins.ajouter');
    Route::post('/administrateurs/{user}/basculer', [AdministrateurController::class, 'basculer'])->name('admins.basculer');
    Route::delete('/administrateurs/{user}', [AdministrateurController::class, 'supprimer'])->name('admins.supprimer');

    Route::get('/compte', [CompteController::class, 'afficher'])->name('compte');
    Route::post('/compte/mot-de-passe', [CompteController::class, 'motDePasse'])
        ->middleware('throttle:10,1,compte-mdp')->name('compte.mdp');
});
