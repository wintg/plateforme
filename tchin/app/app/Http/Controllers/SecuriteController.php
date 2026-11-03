<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Biometrie;
use App\Support\TchinPin;
use Illuminate\Http\Request;

/**
 * La sécurité du compte (28 sept. 2026) : la fenêtre components/premiere-visite
 * fait créer le Tchin PIN puis propose la biométrie de l'appareil — une seule
 * fois, à la première visite ; ensuite tout se règle dans Paramètres (créer ou
 * changer le PIN, activer ou retirer la biométrie). Tout en JSON.
 */
class SecuriteController extends Controller
{
    /** La première visite a eu lieu (réglée ou passée) : on ne la redemande plus. */
    public function vue(Request $request)
    {
        User::whereKey($request->user()->id)->whereNull('securite_demandee_at')->update(['securite_demandee_at' => now()]);

        return response()->json(['ok' => true]);
    }

    /** Le premier Tchin PIN. */
    public function pin(Request $request)
    {
        $data = $request->validate(['pin' => 'required|string|max:12', 'confirmation' => 'required|string|max:12']);
        try {
            TchinPin::definir($request->user(), $data['pin'], $data['confirmation']);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true]);
    }

    /** Changer de PIN, étape 1 : l'actuel est-il le bon ? (Les erreurs comptent, comme pour un envoi.) */
    public function pinVerifier(Request $request)
    {
        $data = $request->validate(['pin' => 'required|string|max:12']);
        try {
            TchinPin::verifier($request->user(), $data['pin']);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true]);
    }

    /** Changer de PIN, étape 2 : l'actuel (revérifié) et le nouveau, deux fois. */
    public function pinChanger(Request $request)
    {
        $data = $request->validate([
            'ancien'       => 'required|string|max:12',
            'pin'          => 'required|string|max:12',
            'confirmation' => 'required|string|max:12',
        ]);
        try {
            TchinPin::changer($request->user(), $data['ancien'], $data['pin'], $data['confirmation']);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        // L'e-mail de sécurité (3 nov. 2026), comme depuis Letou.
        \App\Services\AvisEmail::envoyer($request->user(), 'Votre Tchin PIN a changé',
            'Votre Tchin PIN vient d’être changé depuis Paramètres › Sécurité. Si ce n’est pas vous, changez-le tout de suite et répondez à ce message.',
            route('parametres'), 'Ouvrir mes paramètres', 'pin:'.now()->timestamp, 'connexion');

        return response()->json(['ok' => true]);
    }

    /** Ce que navigator.credentials.create() attend pour enregistrer cet appareil. */
    public function biometrieOptions(Request $request)
    {
        return response()->json(['ok' => true, 'options' => Biometrie::optionsCreation($request->user())]);
    }

    /** La réponse de l'appareil : vérifiée, puis sa clé publique est gardée. */
    public function biometrie(Request $request)
    {
        $data = $request->validate([
            'id'                => 'required|string|max:1400',
            'clientDataJSON'    => 'required|string|max:8000',
            'attestationObject' => 'required|string|max:30000',
        ]);
        try {
            $cle = Biometrie::enregistrer($request->user(), $data, (string) $request->userAgent());
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'id' => $cle->credential_id]);
    }

    /**
     * Un appareil qui a DÉJÀ une clé Tchin (passkey synchronisée, ou gardée d'avant) ne peut pas
     * en créer une 2e (2 oct. 2026) : il signe un défi avec la sienne, et on lui dit laquelle c'est.
     */
    public function biometrieReconnaitreOptions(Request $request)
    {
        $options = Biometrie::optionsConfirmation($request->user(), 'reconnaitre-appareil');

        return response()->json(['ok' => $options !== null, 'options' => $options]);
    }

    public function biometrieReconnaitre(Request $request)
    {
        $data = $request->validate([
            'id'                => 'required|string|max:1400',
            'clientDataJSON'    => 'required|string|max:8000',
            'authenticatorData' => 'required|string|max:4000',
            'signature'         => 'required|string|max:2000',
        ]);
        try {
            Biometrie::verifier($request->user(), $data, 'reconnaitre-appareil');
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'id' => $data['id']]);
    }

    /** Retirer la biométrie de cet appareil. */
    public function biometrieRetirer(Request $request)
    {
        $data = $request->validate(['id' => 'required|string|max:1400']);
        Biometrie::retirer($request->user(), $data['id']);

        return response()->json(['ok' => true]);
    }
}
