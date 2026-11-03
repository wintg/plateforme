<?php

namespace App\Http\Controllers;

use App\Services\McpDemandes;
use App\Support\TchinPinRefuse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Les pages des IA (1er nov. 2026) : confirmer une demande préparée par une IA (serveur MCP) avec le Tchin PIN, et
 * ouvrir un relevé PDF. Elles ne s'ouvrent qu'au compte concerné, connecté à Tchin ; sinon, la connexion (bulle ou
 * feuille, mcp/cadre). Sans connexion, rien ne dit si l'adresse existe. Jamais dans un cadre, jamais en cache.
 */
class McpDemandeController extends Controller
{
    private static function protege($r)
    {
        return $r->header('X-Frame-Options', 'DENY')->header('Content-Security-Policy', "frame-ancestors 'none'")
            ->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow')->header('Referrer-Policy', 'no-referrer');
    }

    public function page(Request $request, string $jeton)
    {
        $u = $request->user();
        $d = $u ? McpDemandes::trouver($u, $jeton) : null;

        // L'IA qui a préparé la demande : son nom seulement si elle est vérifiée (jamais une marque usurpée).
        $client = $d && $d->client_id ? \App\Services\McpOAuth::client($d->client_id) : null;

        return self::protege(response()->view('mcp.confirmer', [
            'etat' => ! $u ? 'connexion' : ($d ? $d->statut : 'introuvable'),
            'd' => $d, 'user' => $u,
            'client' => $client ? \App\Services\McpOAuth::nomAffiche($client) : null,
            'clientVerifie' => $client ? \App\Services\McpOAuth::verifie($client) : true,
        ]));
    }

    public function decider(Request $request, string $jeton)
    {
        $u = $request->user();
        $d = $u ? McpDemandes::trouver($u, $jeton) : null;
        if (! $d) {
            return response()->json(['ok' => false, 'message' => 'Demande introuvable.'], 404);
        }
        if ($request->input('decision') !== 'confirmer') {
            McpDemandes::refuser($u, $d);

            return response()->json(['ok' => true]);
        }
        try {
            McpDemandes::confirmer($u, $d, (string) $request->input('pin', ''));
        } catch (TchinPinRefuse $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'fini' => true, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true]);
    }

    /** Le relevé : seulement au compte qui l'a demandé, connecté. Affiché dans le navigateur (PDF). */
    public function fichier(Request $request, string $jeton)
    {
        $u = $request->user() ?? \App\Support\Relecture::session();
        if (! $u) {
            return self::protege(response()->view('mcp.fichier', ['etat' => 'connexion']));
        }
        $f = strlen($jeton) === 40 ? Cache::get('ia-fichier:'.hash('sha256', $jeton)) : null;
        if (! $f || (int) $f['user_id'] !== $u->id || ! Storage::disk('local')->exists($f['chemin'])) {
            return self::protege(response()->view('mcp.fichier', ['etat' => 'introuvable'], 404));
        }

        return self::protege(response(Storage::disk('local')->get($f['chemin']), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$f['nom'].'"',
        ]));
    }
}
