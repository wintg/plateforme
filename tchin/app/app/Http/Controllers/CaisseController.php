<?php

namespace App\Http\Controllers;

use App\Models\EcranCaisse;
use App\Services\Caisse;
use Illuminate\Http\Request;

/** Les écrans clients du marchand (20 oct. 2026), depuis sa page API : lister, ajouter, nouveau code, retirer. */
class CaisseController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(['ecrans' => $this->liste($request)]);
    }

    public function creer(Request $request)
    {
        $d = $request->validate(['nom' => 'required|string|max:60']);
        try {
            $e = Caisse::creer($request->user(), $d['nom']);
        } catch (\DomainException $ex) {
            return response()->json(['message' => $ex->getMessage()], 422);
        }

        return response()->json(['ecrans' => $this->liste($request), 'code' => ['uid' => $e->uid, 'code' => $e->code]]);
    }

    public function code(Request $request, string $uid)
    {
        $e = $this->mien($request, $uid);

        return response()->json(['ecrans' => $this->liste($request), 'code' => ['uid' => $e->uid, 'code' => Caisse::nouveauCode($e)]]);
    }

    public function retirer(Request $request, string $uid)
    {
        Caisse::retirer($this->mien($request, $uid));

        return response()->json(['ecrans' => $this->liste($request)]);
    }

    private function liste(Request $request): array
    {
        return Caisse::ecrans($request->user())->map(fn ($e) => Caisse::fiche($e))->values()->all();
    }

    private function mien(Request $request, string $uid): EcranCaisse
    {
        $e = EcranCaisse::where('uid', $uid)->where('user_id', $request->user()->id)->whereNull('retire_le')->first();
        abort_unless($e, 404);

        return $e;
    }
}
