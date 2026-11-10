<?php

namespace App\Http\Controllers;

use App\Models\Connexion;
use App\Models\User;
use App\Services\Alerte;
use App\Support\EtatServices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * La page d'accueil de wintg.org EST la page de connexion. Identifiant + mot de passe.
 * 5 essais ratés par identifiant et par adresse IP = 15 min de blocage ; 20 essais ratés par adresse IP = 1 h.
 * Chaque essai est noté dans le journal ; chaque connexion réussie et chaque blocage part sur Telegram.
 */
class ConnexionController extends Controller
{
    public const ESSAIS = 5;

    public const BLOCAGE_S = 900;

    public const ESSAIS_IP = 20;

    public function afficher()
    {
        if (Auth::check()) {
            return redirect()->route('tableau');
        }

        return view('connexion', ['carte' => EtatServices::carte()]);
    }

    /** La carte d'état en JSON (rafraîchissement de la page de connexion, chaque minute). */
    public function etat()
    {
        return response()->json(EtatServices::carte())->header('Cache-Control', 'no-store');
    }

    public function connecter(Request $request)
    {
        $donnees = $request->validate([
            'identifiant' => 'required|string|max:80',
            'mot_de_passe' => 'required|string|max:200',
        ], [
            'identifiant.required' => 'Tapez votre identifiant.',
            'mot_de_passe.required' => 'Tapez votre mot de passe.',
        ]);

        $tape = Str::limit(trim($donnees['identifiant']), 80, '');
        $ip = (string) $request->ip();
        $cle = 'connexion:'.mb_strtolower($tape).'|'.$ip;
        $cleIp = 'connexion-ip:'.$ip;

        if (RateLimiter::tooManyAttempts($cle, self::ESSAIS) || RateLimiter::tooManyAttempts($cleIp, self::ESSAIS_IP)) {
            $attente = max(RateLimiter::availableIn($cle), RateLimiter::availableIn($cleIp));
            $this->noter($request, null, $tape, false, 'bloque');

            return $this->refus("Trop d'essais. Réessayez dans ".max(1, (int) ceil($attente / 60)).' min.', $tape);
        }

        $user = User::parIdentifiant($tape);
        // Même durée de calcul que l'identifiant existe ou non (on ne laisse pas deviner les comptes).
        $bon = $user ? Hash::check($donnees['mot_de_passe'], $user->password) : (Hash::make(Str::random(20)) && false);

        if (! $user || ! $bon || ! $user->actif) {
            $motif = ! $user ? 'inconnu' : (! $bon ? 'mot_de_passe' : 'desactive');
            RateLimiter::hit($cle, self::BLOCAGE_S);
            RateLimiter::hit($cleIp, 3600);
            $this->noter($request, $user, $tape, false, $motif);

            if (RateLimiter::attempts($cle) === self::ESSAIS) {
                Alerte::envoyer('⚠️ '.self::ESSAIS.' essais ratés pour « <b>'.Alerte::e($tape).'</b> » depuis '.Alerte::e($ip)
                    .". Bloqué 15 min.\n".Alerte::e((new Connexion(['navigateur' => $request->userAgent()]))->appareil()));
            }

            return $this->refus('Identifiant ou mot de passe incorrect.', $tape);
        }

        RateLimiter::clear($cle);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('connecte_le', now()->timestamp);

        if (Hash::needsRehash($user->password)) {
            $user->password = $donnees['mot_de_passe'];
        }
        $user->forceFill(['derniere_connexion_at' => now(), 'derniere_connexion_ip' => $ip])->save();
        $trace = $this->noter($request, $user, $tape, true, null);

        Alerte::envoyer('🔐 Connexion de <b>'.Alerte::e($user->affiche()).'</b> ('.Alerte::e($user->username).")\n"
            .Alerte::e($ip).' · '.Alerte::e($trace->appareil()));

        return redirect()->intended(route('tableau'));
    }

    public function deconnecter(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('connexion')->with('message', 'Vous êtes déconnecté.');
    }

    private function refus(string $message, string $tape)
    {
        return back()->withErrors(['identifiant' => $message])->withInput(['identifiant' => $tape]);
    }

    private function noter(Request $request, ?User $user, string $tape, bool $reussie, ?string $motif): Connexion
    {
        return Connexion::create([
            'user_id' => $user?->id,
            'username_tape' => $tape !== '' ? $tape : '-',
            'ip' => (string) $request->ip(),
            'navigateur' => Str::limit((string) $request->userAgent(), 250, ''),
            'reussie' => $reussie,
            'motif' => $motif,
        ]);
    }
}
