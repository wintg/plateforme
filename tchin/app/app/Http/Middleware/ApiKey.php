<?php

namespace App\Http\Middleware;

use App\Models\ApiApp;
use Closure;
use Illuminate\Http\Request;

class ApiKey
{
    public function handle(Request $request, Closure $next)
    {
        $pub = $request->header('TCHIN-PUBLIC-KEY');
        $sec = $request->header('TCHIN-PRIVATE-KEY');

        if (! $pub || ! $sec) {
            return response()->json(['success' => false, 'message' => 'Clés API manquantes (TCHIN-PUBLIC-KEY, TCHIN-PRIVATE-KEY).'], 401);
        }

        // On cherche par clé publique, puis on compare la clé privée à temps constant :
        // une comparaison SQL fuit de l'information par le temps de réponse.
        $app = ApiApp::where('public_key', $pub)->first();
        if (! $app || ! hash_equals((string) $app->secret_key, (string) $sec)) {
            return response()->json(['success' => false, 'message' => 'Clés API invalides.'], 401);
        }

        // Un compte bloqué ne peut plus utiliser l'API.
        if (\App\Models\User::where('id', $app->user_id)->value('blocked')) {
            return response()->json(['success' => false, 'message' => 'Compte suspendu.'], 403);
        }

        $request->attributes->set('apiApp', $app);

        return $next($request);
    }
}
