<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Une connexion dure UN MOIS, pas plus (décision du 23 oct. 2026, reprise dans les CGU et la politique de sécurité).
 * L'heure de connexion est gardée dans la session (posée ici si elle manque, pour les sessions déjà ouvertes).
 * Passé 30 jours, l'utilisateur est déconnecté, même s'il est actif, et doit se reconnecter par le code envoyé par e-mail.
 * SESSION_LIFETIME (.env) est aussi de 30 jours : une session inactive expire au même terme.
 */
class SessionUnMois
{
    public const JOURS = 30;

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && $request->hasSession()) {
            $depuis = (int) $request->session()->get('connecte_le', 0);
            if (! $depuis) {
                $request->session()->put('connecte_le', time());
            } elseif (time() - $depuis > self::JOURS * 86400) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Votre session a expiré. Reconnectez-vous.'], 401);
                }

                return redirect('/');
            }
        }

        return $next($request);
    }
}
