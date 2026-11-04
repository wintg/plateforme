<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Invité qui tente d'accéder à une page protégée -> accueil (l'auth se fait via la bulle)
        $middleware->redirectGuestsTo(fn () => '/');
        // Middleware admin (back-office /wintg)
        $middleware->alias([
            'admin'      => \App\Http\Middleware\EnsureAdmin::class,
            'apikey'     => \App\Http\Middleware\ApiKey::class,
            'partner'    => \App\Http\Middleware\PartnerKey::class,
            'notblocked' => \App\Http\Middleware\EnsureNotBlocked::class,
        ]);
        // Webhooks (entrant interne + API publique) -> pas de jeton CSRF
        $middleware->validateCsrfTokens(except: ['api/paydunya/*', 'api/v1/*', 'api/partner/*', 'webhook', 'verifier/*', 'pay/*', 'retrait/*', 'mcp', 'mcp/*', 'oauth/enregistrer', 'oauth/jeton', 'oauth/revoquer', 'whatsapp/flux', 'w/*', 'shopify/webhooks', 'shopify/paiements/*', 'shopify/tchin']);
        // En-têtes de sécurité (HSTS, anti-sniff, anti-clickjacking…)
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // Une connexion dure un mois au plus (23 oct. 2026).
        $middleware->web(append: [\App\Http\Middleware\SessionUnMois::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
