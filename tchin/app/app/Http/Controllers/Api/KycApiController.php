<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KycApiVerification;
use App\Services\VerificationsApi;
use Illuminate\Http\Request;

/**
 * L'API de vérification d'identité (17 oct. 2026), avec les clés Tchin habituelles.
 * Voir App\Services\VerificationsApi et la documentation (doc.wintg.group/kyc).
 */
class KycApiController extends Controller
{
    /** POST /api/v1/kyc/verifications : une vérification à ouvrir chez le client. */
    public function store(Request $request)
    {
        $app = $request->attributes->get('apiApp');

        // Comme pour les paiements : un champ vide ou un placeholder non remplacé ne bloque pas.
        foreach (['reference', 'callback_url', 'env'] as $opt) {
            $v = $request->input($opt);
            if (! is_string($v) || trim($v) === '' || str_starts_with(trim($v), '<')) {
                $request->merge([$opt => null]);
            }
        }
        $data = $request->validate([
            'reference'    => 'nullable|string|max:120',
            'callback_url' => 'nullable|url|max:500',
            'env'          => 'nullable|in:test,live',
        ]);
        $data['env'] = $data['env'] ?? 'live';

        if ($data['env'] === 'live' && ! VerificationsApi::soldeSuffisant($app->user_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Solde insuffisant : une vérification coûte '.VerificationsApi::prix().' FCFA, pris sur votre solde Tchin.',
            ], 402);
        }

        $v = VerificationsApi::creer($app, $data);

        return response()->json(['success' => true, 'data' => VerificationsApi::resultat($v)], 201);
    }

    /** GET /api/v1/kyc/verifications/{id} : où elle en est, et le verdict. */
    public function show(Request $request, string $id)
    {
        $app = $request->attributes->get('apiApp');
        $v = KycApiVerification::where('jeton', $id)->where('user_id', $app->user_id)->first();
        if (! $v) {
            return response()->json(['success' => false, 'message' => 'Vérification introuvable.'], 404);
        }

        return response()->json(['success' => true, 'data' => VerificationsApi::resultat($v)]);
    }
}
