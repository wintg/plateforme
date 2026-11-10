<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Une session du panneau dure 12 h au plus (même active), et s'arrête tout de suite si le compte est désactivé.
 * L'inactivité (2 h) est gérée par la durée de la session (SESSION_LIFETIME).
 */
class SessionLimitee
{
    public const DUREE_MAX_S = 43200;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $debut = (int) $request->session()->get('connecte_le', 0);
        $message = null;

        if ($user && ! $user->actif) {
            $message = 'Votre compte a été désactivé.';
        } elseif ($debut === 0 || now()->timestamp - $debut > self::DUREE_MAX_S) {
            $message = 'Session terminée, reconnectez-vous.';
        }

        if ($message) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('connexion')->with('message', $message);
        }

        return $next($request);
    }
}
