<?php

namespace App\Http\Controllers;

use App\Models\Coffre;
use App\Services\Coffres;
use App\Support\TchinPinRefuse;
use Illuminate\Http\Request;

/** Le coffre de la banque (20 oct. 2026) : chiffrer, ouvrir, suivre, arrêter ou reprendre les dépôts. */
class CoffreController extends Controller
{
    private const REGLES = [
        'pays'         => 'required|string|size:2',
        'methode'      => 'required|string|max:40',
        'telephone'    => 'required|string|max:20',
        'unite'        => 'required|in:jour,semaine,mois',
        'n'            => 'required|integer|min:1|max:12',
        'montant'      => 'required|integer',
        'duree'        => 'required|integer|min:1|max:120',
    ];

    public function liste(Request $request)
    {
        return response()->json(['coffres' => Coffres::liste($request->user())]);
    }

    public function devis(Request $request)
    {
        try {
            $p = Coffres::devis($request->user(), $request->validate(self::REGLES));
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['apercu' => $p['apercu']]);
    }

    public function creer(Request $request)
    {
        $d = $request->validate(self::REGLES + ['pin' => 'required|string|max:12']);
        try {
            $c = Coffres::creer($request->user(), $d, $d['pin']);
        } catch (TchinPinRefuse $e) {
            return response()->json(['message' => $e->getMessage(), 'pin' => true], 422);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['coffre' => Coffres::fiche($c), 'coffres' => Coffres::liste($request->user())]);
    }

    public function arreter(Request $request, string $jeton)
    {
        Coffres::arreter($this->mien($request, $jeton));

        return response()->json(['coffres' => Coffres::liste($request->user())]);
    }

    public function reprendre(Request $request, string $jeton)
    {
        Coffres::reprendre($this->mien($request, $jeton));

        return response()->json(['coffres' => Coffres::liste($request->user())]);
    }

    private function mien(Request $request, string $jeton): Coffre
    {
        $c = Coffre::where('jeton', $jeton)->where('user_id', $request->user()->id)->first();
        abort_unless($c, 404);

        return $c;
    }
}
