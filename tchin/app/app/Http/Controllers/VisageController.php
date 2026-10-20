<?php

namespace App\Http\Controllers;

use App\Models\VisagePaiement;
use App\Services\EnrolementVisage;
use Illuminate\Http\Request;

/**
 * Paramètres › Sécurité › « Enregistrer mes informations faciales » (17 oct. 2026), pour
 * le paiement par visage. Il faut avoir vérifié son identité. Le téléphone envoie quatre
 * vues ; `kyc:verifier` les analyse en quelques secondes (App\Services\EnrolementVisage) ;
 * la page attend le verdict (`etat`).
 */
class VisageController extends Controller
{
    public function enregistrer(Request $request)
    {
        $u = $request->user();
        if (($u->kyc_status ?? 'none') !== 'approved') {
            return response()->json(['ok' => false, 'message' => 'Vérifiez d’abord votre identité.'], 403);
        }
        if (! EnrolementVisage::pret()) {
            return response()->json(['ok' => false, 'message' => 'L’enregistrement n’est pas disponible pour le moment.'], 503);
        }
        $regles = collect(EnrolementVisage::VUES)->mapWithKeys(fn ($c) => [$c => 'required|image|max:8192'])->all();
        $validateur = \Illuminate\Support\Facades\Validator::make($request->all(), $regles);
        if ($validateur->fails()) {
            return response()->json(['ok' => false, 'message' => 'Les vues ne sont pas arrivées. Recommencez.'], 422);
        }
        $e = EnrolementVisage::recevoir($u, $request->only(EnrolementVisage::VUES));

        return response()->json(['ok' => true, 'statut' => $e->statut]);
    }

    /** Où en est le visage du compte : aucun, analyse, actif, refuse (avec la raison). */
    public function etat(Request $request)
    {
        return response()->json(self::etatDe($request->user()->id));
    }

    public function supprimer(Request $request)
    {
        VisagePaiement::where('user_id', $request->user()->id)->whereIn('statut', ['actif', 'analyse'])->get()
            ->each(function (VisagePaiement $e) {
                EnrolementVisage::effacerPhotos($e);
                $e->forceFill(['statut' => 'supprime', 'gabarit' => null, 'vues' => null])->save();
            });

        return response()->json(['ok' => true] + self::etatDe($request->user()->id));
    }

    /** Accepter ou non d'être débité par son visage (20 oct. 2026). Le visage reste enregistré. */
    public function activer(Request $request)
    {
        $actif = $request->boolean('actif');
        \App\Models\User::whereKey($request->user()->id)->update(['paiement_visage' => $actif]);

        return response()->json(['ok' => true, 'paiement' => $actif]);
    }

    public static function etatDe(int $userId): array
    {
        $dernier = VisagePaiement::where('user_id', $userId)->whereIn('statut', ['analyse', 'traitement', 'actif', 'refuse'])->latest('id')->first();
        $actif = VisagePaiement::actifDe($userId);
        // Un essai refusé après un visage actif : le visage actif reste.
        if ($actif && $dernier && $dernier->statut === 'refuse' && $dernier->id > $actif->id) {
            return ['statut' => 'actif', 'depuis' => $actif->analyse_le?->fuseau()->translatedFormat('j F Y'), 'motif' => $dernier->motif, 'essai' => 'refuse'];
        }
        if (! $dernier) {
            return ['statut' => 'aucun'];
        }

        return [
            'statut' => $dernier->statut === 'traitement' ? 'analyse' : $dernier->statut,
            'depuis' => $dernier->statut === 'actif' ? $dernier->analyse_le?->fuseau()->translatedFormat('j F Y') : null,
            'motif'  => $dernier->statut === 'refuse' ? $dernier->motif : null,
        ];
    }
}
