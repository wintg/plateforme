<?php

namespace App\Http\Controllers;

use App\Models\Connexion;
use App\Models\Reglage;
use App\Support\Machine;

/** La vue d'ensemble : l'état du serveur (lu en direct) et les dernières connexions. */
class TableauController extends Controller
{
    public function afficher()
    {
        return view('tableau', [
            'nom' => Machine::nom(),
            'disque' => Machine::disque(),
            'memoire' => Machine::memoire(),
            'charge' => Machine::charge(),
            'allume' => Machine::allume(),
            'connexions' => Connexion::with('user')->latest('id')->limit(6)->get(),
            // Provisoire : la clé API Claude se colle ici (on sait seulement si elle existe, jamais sa valeur)
            'cleClaude' => Reglage::with('auteur')->find(ClaudeController::CLE),
        ]);
    }
}
