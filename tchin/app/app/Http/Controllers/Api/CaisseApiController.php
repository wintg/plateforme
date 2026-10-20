<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaiementVisage;
use App\Models\User;
use App\Services\Caisse;
use Illuminate\Http\Request;

/**
 * Le paiement en caisse par l'API (20 oct. 2026), avec les clés Tchin habituelles : la caisse du marchand
 * envoie un montant à un écran client ; le client y montre son visage puis tape son Tchin PIN.
 * Voir App\Services\Caisse et la documentation (doc.wintg.group/tchin/caisse).
 */
class CaisseApiController extends Controller
{
    /** GET /api/v1/terminals : les écrans clients du compte. */
    public function terminals(Request $request)
    {
        $app = $request->attributes->get('apiApp');

        return response()->json(['success' => true, 'data' => Caisse::ecrans(User::findOrFail($app->user_id))->map(fn ($e) => Caisse::fiche($e))->values()]);
    }

    /** POST /api/v1/terminal/payments : un montant à payer sur un écran client. */
    public function store(Request $request)
    {
        $app = $request->attributes->get('apiApp');
        foreach (['reference', 'callback_url', 'env'] as $opt) {
            $v = $request->input($opt);
            if (! is_string($v) || trim($v) === '' || str_starts_with(trim($v), '<')) {
                $request->merge([$opt => null]);
            }
        }
        $d = $request->validate([
            'terminal_id'  => 'required|string|max:40',
            'amount'       => 'required|integer',
            'reference'    => 'nullable|string|max:120',
            'callback_url' => 'nullable|url|max:500',
            'env'          => 'nullable|in:test,live',
        ]);
        try {
            $p = Caisse::demander($app, $d);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'data' => Caisse::resultat($p)], 201);
    }

    /** GET /api/v1/terminal/payments/{id} : où en est le paiement. */
    public function show(Request $request, string $id)
    {
        $p = $this->trouver($request, $id);
        if (! $p) {
            return response()->json(['success' => false, 'message' => 'Paiement introuvable.'], 404);
        }

        return response()->json(['success' => true, 'data' => Caisse::resultat(Caisse::expirer($p))]);
    }

    /** POST /api/v1/terminal/payments/{id}/cancel : la caisse annule (tant que le client n'a pas payé). */
    public function cancel(Request $request, string $id)
    {
        $p = $this->trouver($request, $id);
        if (! $p) {
            return response()->json(['success' => false, 'message' => 'Paiement introuvable.'], 404);
        }
        if (! Caisse::annuler($p)) {
            return response()->json(['success' => false, 'message' => 'Ce paiement ne peut plus être annulé.', 'data' => Caisse::resultat($p->fresh())], 409);
        }

        return response()->json(['success' => true, 'data' => Caisse::resultat($p->fresh())]);
    }

    private function trouver(Request $request, string $id): ?PaiementVisage
    {
        $app = $request->attributes->get('apiApp');

        return PaiementVisage::where('jeton', $id)->where('marchand_id', $app->user_id)->first();
    }
}
