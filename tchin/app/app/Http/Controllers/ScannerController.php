<?php

namespace App\Http\Controllers;

use App\Services\EnvoisComptes;
use App\Support\Biometrie;
use App\Support\TchinPin;
use App\Support\TchinPinRefuse;
use Illuminate\Http\Request;

/**
 * Le scanner de l'en-tête (27 sept. 2026) : trouver un compte Tchin par son QR
 * code ou son Tchin ID, puis lui envoyer de l'argent ou des TRX, confirmé par le
 * Tchin PIN (App\Services\EnvoisComptes, App\Support\TchinPin). Tout en JSON,
 * pour la fenêtre du layout (components/scanner).
 */
class ScannerController extends Controller
{
    public function etat(Request $request)
    {
        return response()->json(EnvoisComptes::etat($request->user()));
    }

    public function trouver(Request $request)
    {
        $data = $request->validate(['id' => 'required|string|max:60']);
        try {
            $u = EnvoisComptes::trouver($data['id'], $request->user());
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

        return response()->json(['ok' => true, 'compte' => EnvoisComptes::fiche($u)]);
    }

    /** Le premier Tchin PIN (le changer se fera dans Paramètres). */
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

    /** Les champs d'un envoi (sans ce qui le confirme). */
    private static function regles(): array
    {
        return [
            'id'      => 'required|string|max:60',
            'nature'  => 'required|in:argent,trx',
            'de'      => 'required_if:nature,argent|nullable|string|size:2',
            'vers'    => 'required_if:nature,argent|nullable|string|size:2',
            'montant' => 'required|numeric|min:0|max:'.EnvoisComptes::MAXIMUM,
            'cle'     => 'required|string|min:16|max:64',
        ];
    }

    /** L'empreinte d'un envoi : la biométrie ne confirme que CET envoi-là (App\Support\Biometrie). */
    private static function objet(array $d): string
    {
        return (string) json_encode([
            mb_strtolower(trim((string) $d['id'])), (string) $d['nature'],
            strtoupper((string) ($d['de'] ?? '')), strtoupper((string) ($d['vers'] ?? '')),
            number_format((float) $d['montant'], 6, '.', ''), (string) $d['cle'],
        ]);
    }

    /** Le défi biométrique de cet envoi ; ok = false si l'appareil n'a pas la biométrie. */
    public function defi(Request $request)
    {
        $data = $request->validate(self::regles());
        $options = Biometrie::optionsConfirmation($request->user(), self::objet($data));

        return response()->json(['ok' => $options !== null, 'options' => $options]);
    }

    public function envoyer(Request $request)
    {
        $data = $request->validate(self::regles() + [
            'pin'                    => 'required|string|max:12',
            'via'                    => 'nullable|in:scan,photo,id,recent',
            // Confirmé par la biométrie : pin = TchinPin::BIOMETRIE et la signature de l'appareil.
            'bio'                    => 'nullable|array',
            'bio.id'                 => 'nullable|string|max:1400',
            'bio.clientDataJSON'     => 'nullable|string|max:8000',
            'bio.authenticatorData'  => 'nullable|string|max:4000',
            'bio.signature'          => 'nullable|string|max:2000',
        ]);
        $u = $request->user();
        if ($data['pin'] === TchinPin::BIOMETRIE) {
            try {
                Biometrie::verifier($u, (array) ($data['bio'] ?? []), self::objet($data));
            } catch (\DomainException $e) {
                return response()->json(['ok' => false, 'pin' => true, 'message' => $e->getMessage()], 422);
            }
            TchinPin::accorderBiometrie($u);
        }
        try {
            $r = $data['nature'] === 'trx'
                ? EnvoisComptes::envoyerTrx($u, $data['id'], (float) $data['montant'], $data['cle'], $data['pin'], $data['via'] ?? null)
                : EnvoisComptes::envoyerArgent($u, $data['id'], $data['de'], $data['vers'], (int) $data['montant'], $data['cle'], $data['pin'], $data['via'] ?? null);
        } catch (TchinPinRefuse $e) {
            return response()->json(['ok' => false, 'pin' => true, 'message' => $e->getMessage()], 422);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'envoi' => $r]);
    }
}
