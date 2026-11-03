<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class OtpController extends Controller
{
    /** Demande d'un code OTP : génère, stocke (haché, 10 min) et envoie par email. */
    public function request(Request $request)
    {
        $data = $request->validate(
            ['email' => 'required|email'],
            ['email.required' => 'Entrez votre email.', 'email.email' => 'Email invalide.']
        );
        $email = strtolower(trim($data['email']));

        $key = 'otp-req:'.$email;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->json(['ok' => false, 'message' => 'Trop de demandes. Patientez une minute.'], 429);
        }
        RateLimiter::hit($key, 60);

        $code = (string) random_int(100000, 999999);
        Cache::put('otp:'.$email, ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(10));

        try {
            // Boîte dédiée : le quota des notifications ne peut pas bloquer la connexion.
            Mail::mailer('connexion')->to($email)->send(new OtpMail($code));
        } catch (\Throwable $e) {
            Log::error('OTP mail failed: '.$e->getMessage());
            return response()->json(['ok' => false, 'message' => 'Impossible d’envoyer le code pour le moment.'], 500);
        }

        return response()->json(['ok' => true]);
    }

    /** Vérification du code : connecte (ou crée) l'utilisateur. */
    public function verify(Request $request)
    {
        $data = $request->validate(
            ['email' => 'required|email', 'code' => 'required|digits:6'],
            ['code.digits' => 'Le code doit faire 6 chiffres.']
        );
        $email = strtolower(trim($data['email']));

        $rec = Cache::get('otp:'.$email);
        if (! $rec) {
            return response()->json(['ok' => false, 'message' => 'Code expiré. Renvoyez un code.'], 422);
        }
        if ($rec['tries'] >= 5) {
            Cache::forget('otp:'.$email);
            return response()->json(['ok' => false, 'message' => 'Trop d’essais. Renvoyez un code.'], 429);
        }
        if (! Hash::check($data['code'], $rec['hash'])) {
            $rec['tries']++;
            Cache::put('otp:'.$email, $rec, now()->addMinutes(10));
            return response()->json(['ok' => false, 'message' => 'Code incorrect.'], 422);
        }

        Cache::forget('otp:'.$email);

        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => Str::before($email, '@'), 'password' => Hash::make(Str::random(40))]
        );

        // Parrainage (17 oct. 2026) : un compte NOUVEAU venu par un lien d'invitation est relié à son parrain.
        if ($user->wasRecentlyCreated) {
            \App\Http\Controllers\ReferralController::lierDepuisCookie($request, $user);
        }

        if ($user->blocked && $user->closed_at) {
            return response()->json(['ok' => false, 'message' => 'Votre compte a été suspendu. Contactez le support.'], 403);
        }
        if ($user->blocked) {
            // Suspendu (3 nov. 2026) : il se connecte, mais seulement à Letou (la raison, la demande de déblocage).
            Auth::login($user);
            session(['connecte_le' => time()]);
            $request->session()->regenerate();

            return response()->json(['ok' => true, 'redirect' => route('letou')]);
        }

        Auth::login($user); // session d’un mois au plus (SESSION_LIFETIME + middleware SessionUnMois)
        session(['connecte_le' => time()]);
        $request->session()->regenerate();

        return response()->json(['ok' => true, 'redirect' => route('dashboard')]);
    }
}
