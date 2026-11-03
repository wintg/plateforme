<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Les anciennes façons d'encaisser par l'API : le marchand qui construit sa propre page de paiement
 * (POST /payments/{token}/charge, /payments/{token}/crypto) et l'abonnement prélevé sur un numéro donné
 * par le marchand (POST /subscriptions avec customer_phone). Refusées (410) depuis le 3 nov. 2026, à la
 * demande de l'utilisateur : on passe par la feuille de paiement (kit tchin-pay.js : TchinPay.open({ token })).
 */
class AncienneApi
{
    public function handle(Request $request, Closure $next): Response
    {
        // POST /subscriptions : seulement l'ancienne forme (le numéro du client donné par le marchand).
        if ($request->is('api/v1/subscriptions') && ! $request->filled('customer_phone')) {
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'error' => 'method_removed',
            'message' => 'Cette méthode n’existe plus. Ouvrez la feuille de paiement Tchin sur votre site : TchinPay.open({ token }). Guide : https://doc.wintg.group/tchin/paiements',
        ], 410);
    }
}
