<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Les anciennes façons d'encaisser par l'API (19 oct. 2026) : le marchand qui construit sa propre page
 * de paiement (POST /payments/{token}/charge, /payments/{token}/crypto) et l'abonnement prélevé sur un
 * numéro donné par le marchand (POST /subscriptions avec customer_phone). Acceptées jusqu'au
 * 30 novembre 2026 (en-têtes Deprecation/Sunset), refusées ensuite (410) : on passe par la feuille
 * de paiement (kit tchin-pay.js : TchinPay.open({ token })).
 */
class AncienneApi
{
    public const FIN = '2026-12-01 00:00:00';

    public function handle(Request $request, Closure $next): Response
    {
        // POST /subscriptions : seulement l'ancienne forme (le numéro du client donné par le marchand).
        if ($request->is('api/v1/subscriptions') && ! $request->filled('customer_phone')) {
            return $next($request);
        }
        if (now()->gte(self::FIN)) {
            return response()->json([
                'success' => false,
                'message' => 'Cette méthode n’existe plus depuis le 30 novembre 2026. Ouvrez la feuille de paiement Tchin : TchinPay.open({ token }) (https://doc.wintg.group).',
            ], 410);
        }
        $r = $next($request);
        $r->headers->set('Deprecation', 'true');
        $r->headers->set('Sunset', 'Mon, 30 Nov 2026 23:59:59 GMT');
        $r->headers->set('Link', '<https://doc.wintg.group>; rel="deprecation"');

        return $r;
    }
}
