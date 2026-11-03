<?php

namespace App\Http\Controllers;

use App\Models\PaiementVisage;
use App\Services\PaiementsVisage;
use Illuminate\Http\Request;

/**
 * Le TPE des comptes Business (20 oct. 2026) : encaisser par visage. La feuille et la caméra
 * sont dans le tableau de bord (composant x-tpe-visage) ; ici, l'envoi des images et l'état.
 */
class TpeController extends Controller
{
    public function lancer(Request $request)
    {
        $d = $request->validate([
            'montant'  => 'required|integer|min:'.PaiementsVisage::MINIMUM.'|max:'.PaiementsVisage::MAXIMUM,
            'pays'     => 'required|string|size:2',
            'cle'      => 'required|string|max:64|regex:/^[A-Za-z0-9_-]+$/',
            'images'   => 'required|array|size:'.PaiementsVisage::IMAGES,
            'images.*' => 'required|file|mimes:jpg,jpeg|max:4096',
            // Les gestes faits devant la caméra (3 nov. 2026) : clignement + un geste tiré au hasard.
            'geste'    => 'required|in:cligne+bouche,cligne+sourire',
        ], [
            'geste.required' => 'Mettez la page à jour : le client doit faire les gestes demandés.',
            'geste.in' => 'Mettez la page à jour : le client doit faire les gestes demandés.',
            'montant.min' => 'Au moins '.PaiementsVisage::MINIMUM.' FCFA.',
            'montant.max' => 'Au plus '.number_format(PaiementsVisage::MAXIMUM, 0, ',', ' ').' FCFA.',
        ]);
        try {
            $p = PaiementsVisage::creer($request->user(), (int) $d['montant'], strtoupper($d['pays']), $d['cle'], $request->file('images'));
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(PaiementsVisage::etat($p));
    }

    /** Le montant envoyé à un écran client associé (20 oct. 2026) : le client paie sur cet écran. */
    public function versEcran(Request $request)
    {
        $d = $request->validate([
            'montant' => 'required|integer|min:'.PaiementsVisage::MINIMUM.'|max:'.PaiementsVisage::MAXIMUM,
            'ecran'   => 'required|string|max:40',
        ]);
        try {
            $p = \App\Services\Caisse::envoyer($request->user(), ['terminal_id' => $d['ecran'], 'amount' => (int) $d['montant'], 'env' => 'live']);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(PaiementsVisage::etat($p));
    }

    /** Annuler un paiement envoyé à un écran (tant que le client n'a pas payé). */
    public function annuler(Request $request, PaiementVisage $paiement)
    {
        abort_unless($paiement->marchand_id === $request->user()->id, 404);
        \App\Services\Caisse::annuler($paiement, 'Annulé par le marchand.');

        return response()->json(PaiementsVisage::etat($paiement->fresh()));
    }

    /** Le client reconnu tape son Tchin PIN sur le TPE (20 oct. 2026). */
    public function confirmer(Request $request, PaiementVisage $paiement)
    {
        abort_unless($paiement->marchand_id === $request->user()->id, 404);
        $d = $request->validate(['pin' => 'required|string|max:12']);
        try {
            $p = PaiementsVisage::confirmer($paiement, $d['pin']);
        } catch (\App\Support\TchinPinRefuse $e) {
            return response()->json(['message' => $e->getMessage(), 'pin' => true], 422);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(PaiementsVisage::etat($p));
    }

    public function etat(Request $request, PaiementVisage $paiement)
    {
        abort_unless($paiement->marchand_id === $request->user()->id, 404);
        // Envoyé à un écran client : ses délais (le client ne se présente pas) comptent aussi ici.
        if ($paiement->ecran_id) {
            $paiement = \App\Services\Caisse::expirer($paiement);
        }

        return response()->json(PaiementsVisage::etat($paiement));
    }
}
