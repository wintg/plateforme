<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpMail;
use App\Models\User;
use App\Support\PartnerToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Connexion partagée avec les plateformes du groupe.
 *
 * Kiakou n'a pas de comptes à lui : ses marchands sont des comptes Tchin.
 * Deux chemins mènent ici.
 *
 * 1. La session existe déjà — le visiteur arrive sur /sso depuis Kiakou, on
 *    lui rend un jeton signé et il repart connecté, sans rien taper.
 * 2. Elle n'existe pas — Kiakou nous appelle de serveur à serveur avec la clé
 *    partagée, on envoie le code par courriel, puis on vérifie et on crée le
 *    compte Tchin s'il n'existait pas.
 *
 * Les codes suivent exactement les mêmes règles que la connexion Tchin
 * ordinaire : haché en cache, dix minutes, cinq essais, trois demandes par
 * minute et par adresse.
 */
class PartnerAuthController extends Controller
{
    /** Envoie un code à six chiffres. */
    public function request(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);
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
            Log::error('OTP partenaire : envoi impossible — '.$e->getMessage());

            return response()->json(['ok' => false, 'message' => 'Impossible d’envoyer le code pour le moment.'], 500);
        }

        return response()->json([
            'ok' => true,
            'nouveau' => ! User::where('email', $email)->exists(),
        ]);
    }

    /** Vérifie le code, crée le compte Tchin au besoin, rend un jeton. */
    public function verify(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'code' => 'required|digits:6',
        ]);

        $email = strtolower(trim($data['email']));
        $rec = Cache::get('otp:'.$email);

        if (! $rec) {
            return response()->json(['ok' => false, 'message' => 'Code expiré. Demandez-en un nouveau.'], 422);
        }

        if ($rec['tries'] >= 5) {
            Cache::forget('otp:'.$email);

            return response()->json(['ok' => false, 'message' => 'Trop d’essais. Demandez un nouveau code.'], 429);
        }

        if (! Hash::check($data['code'], $rec['hash'])) {
            $rec['tries']++;
            Cache::put('otp:'.$email, $rec, now()->addMinutes(10));

            return response()->json(['ok' => false, 'message' => 'Code incorrect.'], 422);
        }

        Cache::forget('otp:'.$email);

        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => Str::before($email, '@'), 'password' => Hash::make(Str::random(40))],
        );

        if ($user->blocked) {
            return response()->json(['ok' => false, 'message' => 'Ce compte a été suspendu.'], 403);
        }

        return response()->json([
            'ok' => true,
            'jeton' => PartnerToken::make([
                'id' => (int) $user->id,
                'email' => $user->email,
                'nom' => $user->name,
            ]),
        ]);
    }

    /**
     * Point d'entrée du visiteur : si sa session Tchin est ouverte, il repart
     * avec un jeton ; sinon avec « sso=none » et la plateforme lui demandera
     * son adresse.
     */
    public function sso(Request $request)
    {
        $to = (string) $request->query('to');
        $hote = parse_url($to, PHP_URL_HOST);

        // On ne renvoie que vers des adresses connues : sans ce contrôle,
        // n'importe qui pourrait se faire livrer un jeton de session.
        if (! $to || ! in_array($hote, (array) config('tchin.partner_hosts'), true)) {
            return redirect('/');
        }

        $sep = str_contains($to, '?') ? '&' : '?';

        if (! Auth::check() || Auth::user()->blocked) {
            return redirect($to.$sep.'sso=none');
        }

        $user = Auth::user();

        return redirect($to.$sep.'sso='.PartnerToken::make([
            'id' => (int) $user->id,
            'email' => $user->email,
            'nom' => $user->name,
        ]));
    }
}
