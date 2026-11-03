<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Relecture;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Les annuaires d'IA (1er nov. 2026) : le compte de relecture que demandent OpenAI et Anthropic (App\Support\Relecture),
 * et le jeton de vérification du domaine d'OpenAI, servi en texte brut à /.well-known/openai-apps-challenge.
 */
class AnnuairesController extends Controller
{
    public const JETON_OPENAI = 'openai_apps_challenge';

    public function edit()
    {
        $c = Relecture::compte();

        return view('admin.annuaires', [
            'compte' => $c,
            'ouverte' => Relecture::ouverte(),
            'operations' => $c ? \App\Models\Transaction::where('user_id', $c->id)->count() : 0,
            'jeton' => (string) Setting::get(self::JETON_OPENAI),
        ]);
    }

    public function creer()
    {
        $c = Relecture::creer();
        Log::info('annuaires.relecture.compte', ['user' => $c->id]);

        return back()->with('ok', 'Compte de relecture prêt : '.$c->email.' (Boutique démo), avec ses données de test. Choisissez maintenant son mot de passe.');
    }

    public function motDePasse(Request $request)
    {
        $d = $request->validate(['mdp' => ['required', 'string', 'min:12', 'max:100', 'confirmed']], [
            'mdp.required' => 'Écrivez un mot de passe.', 'mdp.min' => 'Au moins 12 caractères.', 'mdp.confirmed' => 'Les deux mots de passe ne sont pas les mêmes.',
        ]);
        if (! Relecture::compte()) {
            return back()->withErrors(['mdp' => 'Créez d’abord le compte de relecture.']);
        }
        Setting::put(Relecture::MDP, Hash::make($d['mdp']));
        Log::info('annuaires.relecture.mdp');

        return back()->with('ok', 'Mot de passe enregistré : la connexion de relecture est ouverte.');
    }

    public function fermer()
    {
        Setting::put(Relecture::MDP, '');
        Log::info('annuaires.relecture.fermee');

        return back()->with('ok', 'Connexion de relecture fermée : plus personne ne peut entrer par mot de passe.');
    }

    public function jeton(Request $request)
    {
        $j = trim((string) $request->input('jeton'));
        if ($j !== '' && ! preg_match('/^[A-Za-z0-9._~:=+\/-]{8,200}$/', $j)) {
            return back()->withErrors(['jeton' => 'Collez le jeton tel qu’OpenAI le donne (lettres, chiffres, sans espace).']);
        }
        Setting::put(self::JETON_OPENAI, $j);

        return back()->with('ok', $j === '' ? 'Jeton retiré.' : 'Jeton enregistré : https://tchin.tech/.well-known/openai-apps-challenge le sert.');
    }

    /** Le jeton de vérification du domaine pour OpenAI : le texte seul, ou 404. */
    public static function defiOpenai()
    {
        $j = (string) Setting::get(self::JETON_OPENAI);

        return $j === '' ? response('', 404) : response($j, 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'no-store']);
    }
}
