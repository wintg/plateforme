<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        // Une page qui a choisi plus strict le garde (pages des IA : no-referrer, DENY).
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        // Anti-clickjacking - sauf la page de paiement et la fenêtre de vérification d'identité de
        // l'API (17 oct. 2026), qui s'affichent en iframe chez le marchand (plugin/popup, js/tchin-kyc.js).
        // La mini app Telegram (4 nov. 2026) : sa page d'entrée s'affiche dans Telegram Web (frame-ancestors posé par TelegramAppController).
        if (! $request->is('pay/*', 'verifier/*', 'retrait/*', 'telegram/app') && ! $response->headers->has('X-Frame-Options')) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        }

        return $response;
    }
}
