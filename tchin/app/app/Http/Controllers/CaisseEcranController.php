<?php

namespace App\Http\Controllers;

use App\Models\EcranCaisse;
use App\Services\Caisse;
use App\Services\PaiementsVisage;
use Illuminate\Http\Request;

/**
 * L'écran client (20 oct. 2026) : tchin.tech/caisse, ouvert sur une tablette ou un téléphone face au client.
 * Sans compte : l'appareil est reconnu par son jeton (cookie « tchin_ecran », reçu en tapant le code
 * d'association). Il attend un paiement envoyé par la caisse, ouvre la caméra, puis le Tchin PIN du client.
 */
class CaisseEcranController extends Controller
{
    public const COOKIE = 'tchin_ecran';

    public function page(Request $request)
    {
        $e = Caisse::ecranDuJeton($request->cookie(self::COOKIE));

        return response()->view('pages.caisse-ecran', ['ecran' => $e, 'depart' => $e ? Caisse::etatEcran($e) : null])
            ->header('Cache-Control', 'no-store');
    }

    public function associer(Request $request)
    {
        $d = $request->validate(['code' => 'required|string|max:12']);
        try {
            [$e, $jeton] = Caisse::associer($d['code']);
        } catch (\DomainException $ex) {
            return response()->json(['message' => $ex->getMessage()], 422);
        }

        return response()->json(['ok' => true] + Caisse::etatEcran($e))
            ->cookie(self::COOKIE, $jeton, 60 * 24 * 365 * 3, '/caisse', null, true, true, false, 'lax');
    }

    public function etat(Request $request)
    {
        $e = $this->ecran($request);

        return response()->json(Caisse::etatEcran($e));
    }

    /** Un paiement de cet écran, même terminé (pour montrer son issue). */
    public function suivi(Request $request)
    {
        $e = $this->ecran($request);
        try {
            $p = Caisse::paiementDeLEcran($e, (string) $request->query('id'));
        } catch (\DomainException $ex) {
            return response()->json(['message' => $ex->getMessage()], 404);
        }

        return response()->json(Caisse::pourEcran(Caisse::expirer($p)));
    }

    public function visage(Request $request)
    {
        $e = $this->ecran($request);
        $d = $request->validate([
            'id'       => 'required|string|max:40',
            'images'   => 'required|array|size:'.PaiementsVisage::IMAGES,
            'images.*' => 'required|file|mimes:jpg,jpeg|max:4096',
            // Les gestes faits devant la caméra (3 nov. 2026) : clignement + un geste tiré au hasard.
            'geste'    => 'required|in:cligne+bouche,cligne+sourire',
        ], ['geste.required' => 'Mettez la page à jour : faites les gestes demandés.', 'geste.in' => 'Mettez la page à jour : faites les gestes demandés.']);
        try {
            $p = Caisse::recevoirImages($e, Caisse::paiementDeLEcran($e, $d['id']), $request->file('images'));
        } catch (\DomainException $ex) {
            return response()->json(['message' => $ex->getMessage()], 422);
        }

        return response()->json(Caisse::pourEcran($p));
    }

    public function pin(Request $request)
    {
        $e = $this->ecran($request);
        $d = $request->validate(['id' => 'required|string|max:40', 'pin' => 'required|string|max:12']);
        try {
            $p = PaiementsVisage::confirmer(Caisse::paiementDeLEcran($e, $d['id']), $d['pin']);
        } catch (\App\Support\TchinPinRefuse $ex) {
            return response()->json(['message' => $ex->getMessage(), 'pin' => true], 422);
        } catch (\DomainException $ex) {
            return response()->json(['message' => $ex->getMessage()], 422);
        }

        return response()->json(Caisse::pourEcran($p));
    }

    public function simuler(Request $request)
    {
        $e = $this->ecran($request);
        $d = $request->validate(['id' => 'required|string|max:40', 'reussi' => 'required|boolean']);
        try {
            $p = Caisse::simuler(Caisse::paiementDeLEcran($e, $d['id']), (bool) $d['reussi']);
        } catch (\DomainException $ex) {
            return response()->json(['message' => $ex->getMessage()], 422);
        }

        return response()->json(Caisse::pourEcran($p));
    }

    /** L'appareil se détache (il faudra un nouveau code). */
    public function oublier(Request $request)
    {
        $e = Caisse::ecranDuJeton($request->cookie(self::COOKIE));
        if ($e) {
            $e->forceFill(['jeton' => null])->save();
        }

        return response()->json(['ok' => true])->withoutCookie(self::COOKIE, '/caisse');
    }

    private function ecran(Request $request): EcranCaisse
    {
        $e = Caisse::ecranDuJeton($request->cookie(self::COOKIE));
        abort_unless($e, 401, 'Écran non associé.');

        return $e;
    }
}
