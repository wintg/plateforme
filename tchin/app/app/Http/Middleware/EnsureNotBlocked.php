<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotBlocked
{
    /** Déconnecte immédiatement un marchand dont le compte a été bloqué. */
    public function handle(Request $request, Closure $next): Response
    {
        // Un compte SUSPENDU (3 nov. 2026) garde seulement Letou : comprendre la raison et demander le déblocage.
        if (Auth::check() && Auth::user()->blocked && ! Auth::user()->closed_at) {
            if ($request->routeIs('letou', 'letou.*', 'logout', 'deconnexion')) {
                return $next($request);
            }
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Compte suspendu : écrivez à Letou pour en savoir plus et le débloquer.'], 423);
            }

            return redirect()->route('letou');
        }
        if (Auth::check() && Auth::user()->blocked) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/')->with('blocked', 'Votre compte a été suspendu. Contactez le support.');
        }

        return $next($request);
    }
}
