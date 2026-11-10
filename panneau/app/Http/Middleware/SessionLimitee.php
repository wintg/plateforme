<?php

namespace App\Http\Middleware;

use App\Support\Reglages;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Une session du panneau dure 12 h au plus (même active), 2 h sans action (durées réglables dans Réglages du serveur),
 * et s'arrête tout de suite si le compte est désactivé. Le volet Claude et la vue d'ensemble interrogent le serveur toutes les quelques secondes : ces lectures ne comptent pas
 * comme une action (sinon un onglet resté ouvert garderait la session vivante sans fin).
 */
class SessionLimitee
{
    /** Les lectures automatiques du volet Claude. */
    private const LECTURES = ['claude.fil', 'claude.image', 'claude.fichier', 'tableau.contenu'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $session = $request->session();
        $debut = (int) $session->get('connecte_le', 0);
        $action = (int) $session->get('action_le', $debut);
        $maintenant = now()->timestamp;
        $message = null;

        if ($user && ! $user->actif) {
            $message = 'Votre compte a été désactivé.';
        } elseif ($debut === 0 || $maintenant - $debut > Reglages::panneau('session_max') * 3600
            || $maintenant - $action > Reglages::panneau('session_inactivite') * 60) {
            $message = 'Session terminée, reconnectez-vous.';
        }

        if ($message) {
            Auth::logout();
            $session->invalidate();
            $session->regenerateToken();
            if ($request->expectsJson()) {
                return response()->json(['erreur' => $message, 'deconnecte' => true], 401);
            }

            return redirect()->route('connexion')->with('message', $message);
        }

        if (! $request->routeIs(...self::LECTURES)) {
            $session->put('action_le', $maintenant);
        }

        return $next($request);
    }
}
