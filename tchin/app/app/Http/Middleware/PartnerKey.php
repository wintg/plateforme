<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Accès réservé aux plateformes du groupe.
 *
 * Rien à voir avec les clés API des marchands : ici c'est une seule clé
 * partagée entre Tchin et ses plateformes sœurs (Kiakou), lue dans
 * l'environnement. Aucun compte marchand n'est en jeu.
 */
class PartnerKey
{
    public function handle(Request $request, Closure $next)
    {
        $attendue = (string) config('tchin.partner_key');
        $donnee = (string) $request->header('X-PARTNER-KEY');

        if ($attendue === '' || $donnee === '' || ! hash_equals($attendue, $donnee)) {
            return response()->json(['ok' => false, 'message' => 'Clé partenaire invalide.'], 401);
        }

        return $next($request);
    }
}
