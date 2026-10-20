<?php

namespace App\Http\Controllers;

use App\Models\PaymentLink;
use App\Services\Letou;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Letou sur la page de paiement (18 oct. 2026) : une question du client, son avis sur la réponse. */
class LetouPaiementController extends Controller
{
    public function demander(Request $request, PaymentLink $link)
    {
        abort_unless($link->active && Letou::actif(), 404);
        $d = $request->validate(['question' => 'required|string|max:600', 'historique' => 'nullable|array|max:12']);
        $r = Letou::repondreClient($link, $d['question'], $d['historique'] ?? []);

        return $r
            ? response()->json(['ok' => true] + $r)
            : response()->json(['ok' => false, 'texte' => 'Je n’arrive pas à répondre pour le moment. Réessayez dans un instant.'], 503);
    }

    public function avis(Request $request, PaymentLink $link, int $echange)
    {
        $d = $request->validate(['utile' => 'required|boolean']);
        DB::table('letou_echanges')->where('id', $echange)->where('payment_link_id', $link->id)->whereNull('utile')
            ->update(['utile' => (bool) $d['utile'], 'updated_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
