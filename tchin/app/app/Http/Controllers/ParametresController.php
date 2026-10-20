<?php

namespace App\Http\Controllers;

use App\Mail\CodeSuppression;
use App\Services\SuppressionCompte;
use App\Support\Fuseau;
use App\Support\Preferences;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * La page Paramètres. Chaque réglage s'enregistre à l'instant, sans bouton
 * « Enregistrer » : la page appelle ces routes en arrière-plan et reçoit du
 * JSON.
 */
class ParametresController extends Controller
{
    public function show(Request $request)
    {
        return view('pages.parametres', [
            'empechement' => SuppressionCompte::empechement($request->user()),
        ]);
    }

    /** L'interrupteur des notifications, et les types retenus. */
    public function notifications(Request $request)
    {
        $data = $request->validate([
            'actives' => 'required|boolean',
            'types'   => 'present|array',
            'types.*' => 'string|in:'.implode(',', array_keys(Preferences::TYPES)),
        ]);

        $types = array_values(array_unique($data['types']));
        // Tout coché : on revient à « tout », pour que les types ajoutés plus
        // tard lui arrivent aussi.
        $tous = count(array_diff(array_keys(Preferences::TYPES), $types)) === 0;

        $request->user()->forceFill([
            'notif_actives' => (bool) $data['actives'],
            'notif_types'   => $tous ? null : $types,
        ])->save();

        return response()->json(['ok' => true]);
    }

    public function releve(Request $request)
    {
        $data = $request->validate(['actif' => 'required|boolean']);
        $request->user()->forceFill(['releve_mensuel' => (bool) $data['actif']])->save();

        return response()->json(['ok' => true]);
    }

    public function fuseau(Request $request)
    {
        $data = $request->validate(['fuseau' => 'required|string|timezone:all']);
        $request->user()->forceFill(['timezone' => $data['fuseau']])->save();

        return response()->json(['ok' => true]);
    }

    /** La devise du compte (bouton rond en haut de l'accueil). */
    public function devise(Request $request)
    {
        $data = $request->validate(['devise' => 'required|string|in:'.implode(',', array_keys(\App\Support\Devises::LISTE))]);
        $request->user()->forceFill(['devise' => $data['devise']])->save();

        return response()->json(['ok' => true, 'nom' => \App\Support\Devises::LISTE[$data['devise']]['nom']]);
    }

    /** Suppression, étape 1 : le code part par e-mail. */
    public function codeSuppression(Request $request)
    {
        $user = $request->user();

        if ($raison = SuppressionCompte::empechement($user)) {
            return response()->json(['ok' => false, 'message' => $raison], 422);
        }

        $cle = 'suppression-code:'.$user->id;
        if (RateLimiter::tooManyAttempts($cle, 3)) {
            return response()->json(['ok' => false, 'message' => 'Trop de demandes. Patientez une minute.'], 429);
        }
        RateLimiter::hit($cle, 60);

        $code = (string) random_int(100000, 999999);
        Cache::put('suppression:'.$user->id, ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(10));

        try {
            // La boîte des codes : le quota des notifications ne peut pas la bloquer.
            Mail::mailer('connexion')->to($user->email)->send(new CodeSuppression($code));
        } catch (\Throwable $e) {
            Log::error('Code de suppression #'.$user->id.' : '.$e->getMessage());

            return response()->json(['ok' => false, 'message' => 'Impossible d’envoyer le code pour le moment. Réessayez dans un instant.'], 500);
        }

        return response()->json(['ok' => true, 'adresse' => self::masquer($user->email)]);
    }

    /** Suppression, étape 2 : le code saisi ferme le compte. */
    public function supprimer(Request $request)
    {
        $data = $request->validate(['code' => 'required|digits:6'], ['code.digits' => 'Le code fait 6 chiffres.']);
        $user = $request->user();
        $cle = 'suppression:'.$user->id;

        $rec = Cache::get($cle);
        if (! $rec) {
            return response()->json(['ok' => false, 'message' => 'Code expiré. Demandez-en un nouveau.'], 422);
        }
        if ($rec['tries'] >= 5) {
            Cache::forget($cle);

            return response()->json(['ok' => false, 'message' => 'Trop d’essais. Demandez un nouveau code.'], 429);
        }
        if (! Hash::check($data['code'], $rec['hash'])) {
            $rec['tries']++;
            Cache::put($cle, $rec, now()->addMinutes(10));

            return response()->json(['ok' => false, 'message' => 'Code incorrect.'], 422);
        }

        // Entre l'envoi du code et sa saisie, de l'argent a pu arriver.
        if ($raison = SuppressionCompte::empechement($user)) {
            return response()->json(['ok' => false, 'message' => $raison], 422);
        }

        Cache::forget($cle);
        SuppressionCompte::supprimer($user);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash('compte_supprime', true);

        return response()->json(['ok' => true, 'suite' => route('compte.supprime')]);
    }

    /** « affi.win.tg@gmail.com » → « af•••@gmail.com ». */
    private static function masquer(string $email): string
    {
        [$nom, $domaine] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($nom, 0, 2).'•••@'.$domaine;
    }
}
