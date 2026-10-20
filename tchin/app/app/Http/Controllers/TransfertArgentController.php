<?php

namespace App\Http\Controllers;

use App\Models\Transfert;
use App\Services\Transferts;
use Illuminate\Http\Request;

/** Le transfert Mobile Money → Mobile Money de l'espace connecté (App\Services\Transferts), en JSON pour la fenêtre. */
class TransfertArgentController extends Controller
{
    private function donnees(Request $request): array
    {
        return $request->validate([
            'de_pays'      => 'required|string|size:2',
            'de_methode'   => 'required|string|max:60',
            'de_tel'       => 'required|string|max:20',
            'vers_pays'    => 'required|string|size:2',
            'vers_methode' => 'required|string|max:60',
            'vers_tel'     => 'required|string|max:20',
            'montant'      => 'required|integer|min:1|max:100000000',
            'otp'          => 'nullable|string|max:12',
            'envoi_prevu'  => 'nullable|string|max:40',
        ]);
    }

    /** Le calcul exact des frais, sans rien créer. */
    public function devis(Request $request)
    {
        try {
            return response()->json(['ok' => true] + Transferts::devis($request->user(), $this->donnees($request)));
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function store(Request $request)
    {
        $d = $this->donnees($request);
        $cle = (string) $request->validate(['cle' => 'required|string|min:16|max:64'])['cle'];
        try {
            return response()->json(Transferts::demander($request->user(), $d, $cle));
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function etat(Request $request, string $jeton)
    {
        $t = Transfert::where('jeton', $jeton)->where('user_id', $request->user()->id)->firstOrFail();

        return response()->json(Transferts::suivre($t));
    }

    /** Un transfert programmé : l'envoyer tout de suite, ou l'annuler (rendu sur le solde). */
    public function maintenant(Request $request, string $jeton)
    {
        $t = Transfert::where('jeton', $jeton)->where('user_id', $request->user()->id)->firstOrFail();
        if (! Transferts::envoyerMaintenant($t)) {
            return response()->json(['ok' => false, 'message' => 'Ce transfert n’est plus programmé.'], 422);
        }

        return response()->json(Transferts::etat($t->fresh()));
    }

    public function annuler(Request $request, string $jeton)
    {
        $t = Transfert::where('jeton', $jeton)->where('user_id', $request->user()->id)->firstOrFail();
        if (! Transferts::annuler($t)) {
            return response()->json(['ok' => false, 'message' => 'Ce transfert n’est plus programmé : il ne peut plus être annulé.'], 422);
        }

        return response()->json(Transferts::etat($t->fresh()));
    }

    public function historique(Request $request)
    {
        return response()->json(['ok' => true, 'transferts' => Transferts::historique($request->user())]);
    }
}
