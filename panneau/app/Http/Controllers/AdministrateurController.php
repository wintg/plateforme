<?php

namespace App\Http\Controllers;

use App\Models\Connexion;
use App\Models\User;
use App\Services\Alerte;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

/**
 * Les administrateurs : chacun son compte. On ne peut ni se désactiver ni se supprimer soi-même,
 * et il reste toujours au moins un administrateur actif.
 */
class AdministrateurController extends Controller
{
    public function index()
    {
        return view('administrateurs', [
            'admins' => User::with('createur')->orderBy('id')->get(),
            'connexions' => Connexion::with('user')->latest('id')->limit(30)->get(),
        ]);
    }

    public function ajouter(Request $request)
    {
        $d = $request->validateWithBag('ajout', [
            'username' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
            'name' => ['nullable', 'string', 'max:60'],
            'mot_de_passe' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'username.required' => 'Choisissez un identifiant.',
            'username.min' => 'L\'identifiant fait au moins 3 caractères.',
            'username.max' => 'L\'identifiant fait au plus 40 caractères.',
            'username.regex' => 'Lettres, chiffres, point, tiret ou souligné seulement.',
            'mot_de_passe.required' => 'Choisissez un mot de passe.',
            'mot_de_passe.confirmed' => 'Les deux mots de passe ne sont pas pareils.',
            'mot_de_passe.min' => 'Au moins 8 caractères.',
            'mot_de_passe.letters' => 'Il faut au moins une lettre.',
            'mot_de_passe.numbers' => 'Il faut au moins un chiffre.',
        ]);

        if (User::parIdentifiant($d['username'])) {
            return back()->withErrors(['username' => 'Cet identifiant existe déjà.'], 'ajout')->withInput($request->except('mot_de_passe', 'mot_de_passe_confirmation'));
        }

        $nouveau = User::create([
            'username' => $d['username'],
            'name' => $d['name'] ?: null,
            'password' => $d['mot_de_passe'],
            'actif' => true,
            'cree_par' => $request->user()->id,
        ]);
        $nouveau->forceFill(['mot_de_passe_change_at' => now()])->save();

        Alerte::envoyer('👤 Nouvel administrateur : <b>'.Alerte::e($nouveau->affiche()).'</b> ('.Alerte::e($nouveau->username).")\nCréé par ".Alerte::e($request->user()->affiche()));

        return redirect()->route('admins')->with('toast', 'Compte « '.$nouveau->username.' » créé.');
    }

    public function basculer(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('toast_erreur', 'Vous ne pouvez pas désactiver votre propre compte.');
        }
        if ($user->actif && User::where('actif', true)->count() <= 1) {
            return back()->with('toast_erreur', 'Il faut au moins un administrateur actif.');
        }

        $user->actif = ! $user->actif;
        $user->save();
        if (! $user->actif) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        Alerte::envoyer(($user->actif ? '✅ Compte réactivé : <b>' : '⛔ Compte désactivé : <b>').Alerte::e($user->username).'</b>'
            ."\nPar ".Alerte::e($request->user()->affiche()));

        return back()->with('toast', $user->actif ? 'Compte « '.$user->username.' » réactivé.' : 'Compte « '.$user->username.' » désactivé.');
    }

    public function supprimer(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('toast_erreur', 'Vous ne pouvez pas supprimer votre propre compte.');
        }
        if ($user->actif && User::where('actif', true)->count() <= 1) {
            return back()->with('toast_erreur', 'Il faut au moins un administrateur actif.');
        }

        DB::table('sessions')->where('user_id', $user->id)->delete();
        $nom = $user->username;
        $user->delete();

        Alerte::envoyer('🗑️ Compte supprimé : <b>'.Alerte::e($nom).'</b>'."\nPar ".Alerte::e($request->user()->affiche()));

        return back()->with('toast', 'Compte « '.$nom.' » supprimé.');
    }
}
