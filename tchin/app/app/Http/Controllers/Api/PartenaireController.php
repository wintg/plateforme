<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccesPartenaires;
use App\Services\OutilsMarchand;
use App\Support\PartnerToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * L'API des plateformes du groupe (22 oct. 2026) : letou ou Kiakou agit sur le compte Tchin de son
 * utilisateur avec les mêmes outils que le serveur MCP marchand, plus modifier et supprimer.
 *
 * Toujours de serveur à serveur : X-PARTNER-KEY (middleware « partner ») et, sauf pour /acces,
 * Authorization: Bearer tpa_… (l'accès de l'utilisateur, voir AccesPartenaires).
 */
class PartenaireController extends Controller
{
    /** Échange le jeton signé de la connexion (180 s, une seule fois) contre un accès durable. */
    public function acces(Request $request)
    {
        $d = $request->validate(['jeton' => 'required|string|max:2000', 'partenaire' => 'required|string|in:'.implode(',', array_keys(AccesPartenaires::PARTENAIRES))]);
        $charge = PartnerToken::read($d['jeton']);
        if (! $charge) {
            return response()->json(['ok' => false, 'message' => 'Jeton de connexion invalide ou périmé.'], 401);
        }
        // Un jeton passe par une adresse : on ne l'accepte qu'une fois.
        if (! Cache::add('partenaire-jeton:'.hash('sha256', $d['jeton']), 1, 600)) {
            return response()->json(['ok' => false, 'message' => 'Ce jeton a déjà servi.'], 409);
        }
        $u = User::find((int) ($charge['id'] ?? 0));
        if (! $u || $u->blocked) {
            return response()->json(['ok' => false, 'message' => 'Compte introuvable ou suspendu.'], 403);
        }

        return response()->json(['ok' => true, 'acces' => AccesPartenaires::ouvrir($u, $d['partenaire'])]);
    }

    /** Les outils disponibles, au format MCP (name, description, inputSchema) : prêts pour une IA. */
    public function outils()
    {
        return response()->json(['ok' => true, 'outils' => OutilsMarchand::definitionsPartenaire()]);
    }

    /** Appelle un outil pour l'utilisateur de l'accès. */
    public function appeler(Request $request, string $outil)
    {
        [$acces, $u] = $this->utilisateur($request);
        if (! $u) {
            return $acces;
        }
        if (! in_array($outil, array_column(OutilsMarchand::definitionsPartenaire(), 'name'), true)) {
            return response()->json(['ok' => false, 'message' => 'Outil inconnu : '.$outil], 404);
        }

        try {
            $r = OutilsMarchand::appeler($u, $outil, (array) $request->json()->all(), 'partenaire');
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('partenaire.outil', ['outil' => $outil, 'user' => $u->id, 'erreur' => $e->getMessage()]);

            return response()->json(['ok' => false, 'message' => 'Tchin n’a pas pu faire cette action pour le moment.'], 500);
        }
        Log::info('partenaire.outil', ['partenaire' => $acces->partenaire, 'user' => $u->id, 'outil' => $outil]);

        return response()->json(['ok' => true, 'resultat' => $r]);
    }

    /** La plateforme rend l'accès (déconnexion, compte supprimé chez elle). */
    public function fermer(Request $request)
    {
        [$acces, $u] = $this->utilisateur($request);
        if (! $u) {
            return $acces;
        }
        AccesPartenaires::fermer((int) $acces->id);

        return response()->json(['ok' => true]);
    }

    /** [accès, utilisateur], ou [réponse d'erreur, null]. */
    private function utilisateur(Request $request): array
    {
        $acces = AccesPartenaires::trouver($request->bearerToken());
        if (! $acces) {
            return [response()->json(['ok' => false, 'message' => 'Accès coupé ou invalide : reconnectez-vous.'], 401), null];
        }
        $u = User::find($acces->user_id);
        if (! $u || $u->blocked) {
            return [response()->json(['ok' => false, 'message' => 'Ce compte a été suspendu.'], 403), null];
        }

        return [$acces, $u];
    }
}
