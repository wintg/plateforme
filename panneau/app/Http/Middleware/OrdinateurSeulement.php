<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Le panneau s'utilise sur ordinateur seulement : un téléphone ou une tablette reçoit le message « Ordinateur seulement »
 * (aucune page, aucun formulaire). Une fenêtre trop étroite et l'iPad (qui se présente comme un Mac) sont repérés dans
 * la page elle-même (CSS et app.js).
 */
class OrdinateurSeulement
{
    private const MOBILE = '/Android|iPhone|iPad|iPod|Mobile|Tablet|Silk|Kindle|Opera Mini|IEMobile|webOS|BlackBerry|BB10|PlayBook/i';

    public function handle(Request $request, Closure $next): Response
    {
        if (preg_match(self::MOBILE, (string) $request->userAgent())) {
            return response()->view('ordinateur', [], 200)->header('Vary', 'User-Agent');
        }

        return $next($request);
    }
}
