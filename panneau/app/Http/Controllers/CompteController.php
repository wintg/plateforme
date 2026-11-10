<?php

namespace App\Http\Controllers;

use App\Services\Alerte;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

/** Mon compte : changer son mot de passe (les autres sessions de ce compte sont fermées). */
class CompteController extends Controller
{
    public function afficher()
    {
        return view('compte');
    }

    public function motDePasse(Request $request)
    {
        $d = $request->validate([
            'actuel' => ['required', 'string', 'current_password'],
            'nouveau' => ['required', 'string', 'confirmed', 'different:actuel', Password::min(8)->letters()->numbers()],
        ], [
            'actuel.required' => 'Tapez votre mot de passe actuel.',
            'actuel.current_password' => 'Ce n\'est pas votre mot de passe actuel.',
            'nouveau.required' => 'Choisissez un nouveau mot de passe.',
            'nouveau.confirmed' => 'Les deux nouveaux mots de passe ne sont pas pareils.',
            'nouveau.different' => 'Le nouveau mot de passe doit être différent de l\'actuel.',
            'nouveau.min' => 'Au moins 8 caractères.',
            'nouveau.letters' => 'Il faut au moins une lettre.',
            'nouveau.numbers' => 'Il faut au moins un chiffre.',
        ]);

        $user = $request->user();
        $user->password = $d['nouveau'];
        $user->mot_de_passe_change_at = now();
        $user->save();

        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();

        Alerte::envoyer('🔑 <b>'.Alerte::e($user->affiche()).'</b> a changé son mot de passe.');

        return back()->with('toast', 'Mot de passe changé.');
    }
}
