<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Locaux;
use Illuminate\Http\Request;

/**
 * Les locaux affichés sur la page Contact : adresse, position, heures.
 *
 * Rien ne paraît sur le site tant que l'interrupteur est coupé — voir
 * App\Support\Locaux.
 */
class LocauxController extends Controller
{
    public function edit()
    {
        return view('admin.locaux', [
            'actif'       => Locaux::actif(),
            'adresse'     => Locaux::adresse(),
            'coordonnees' => Locaux::coordonnees(),
            'horaires'    => Locaux::horaires(),
            'jours'       => Locaux::JOURS,
        ]);
    }

    public function update(Request $request)
    {
        Locaux::enregistrer($request->validate(Locaux::regles(), Locaux::messages()));

        return back()->with('ok', Locaux::actif()
            ? 'Locaux enregistrés : ils sont visibles sur la page Contact.'
            : 'Locaux enregistrés : ils restent masqués sur le site.');
    }
}
