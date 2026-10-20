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
        if (Auth::check() && Auth::user()->blocked) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/')->with('blocked', 'Votre compte a été suspendu. Contactez le support.');
        }

        return $next($request);
    }
}
