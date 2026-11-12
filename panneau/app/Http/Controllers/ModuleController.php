<?php

namespace App\Http\Controllers;

use App\Support\Module;

/** Ce qui sert à toutes les pages à module : suivre une action longue (la page se recharge quand elle est finie). */
class ModuleController extends Controller
{
    public function tache(string $cle)
    {
        $etat = Module::etat($cle);
        abort_unless($etat !== null, 404);

        return response()->json(['en_cours' => Module::enCours($etat), 'tache' => Module::tache($etat)]);
    }
}
