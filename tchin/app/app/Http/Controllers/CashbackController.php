<?php

namespace App\Http\Controllers;

use App\Models\Cashback;
use App\Services\Cashbacks;
use Illuminate\Http\Request;

/**
 * La page Cashback (29 sept. 2026) : la carte cadeau du client — son solde de
 * « Tchin » (1 Tchin = 1 F), gagnés sur chaque dépôt (App\Services\Cashbacks) —
 * et la liste de ses gains. Page de téléphone ; sur ordinateur large, elle
 * s'ouvre dans l'écran de droite.
 */
class CashbackController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $pays = collect(config('operators.countries', []))->whereIn('code', \App\Support\Pays::codesPour($user))
            ->filter(fn ($c) => \App\Support\Pays::actif($c['code']))
            ->map(fn ($c) => ['code' => $c['code'], 'nom' => $c['name'], 'court' => $c['code'] === 'BF' ? 'Burkina' : $c['name'], 'drapeau' => asset('images/country/'.$c['flag'])])
            ->sortBy(fn ($c) => $c['code'] === $user->country ? 0 : 1)->values();
        $tous = Cashback::where('user_id', $user->id);

        return view('pages.cashback', [
            'pays'     => $pays,
            'paysCompte' => $user->country,
            'stats'    => [
                'gagne'     => (int) (clone $tous)->where('tchin', '>', 0)->whereNotNull('gratte_le')->sum('tchin'),
                'converti'  => (int) -(clone $tous)->where('type', 'conversion')->sum('tchin'),
                'cartes'    => (int) (clone $tous)->where('tchin', '>', 0)->whereNotNull('gratte_le')->count(),
            ],
            'solde'    => (int) $user->solde_tchin,
            // Les cartes à gratter (17 oct. 2026), puis les gains déjà grattés.
            'aGratter' => Cashback::where('user_id', $user->id)->whereNull('gratte_le')->latest('id')->limit(30)->get(),
            'gains'    => Cashback::where('user_id', $user->id)->whereNotNull('gratte_le')->latest('id')->simplePaginate(30),
            'taux'     => Cashbacks::taux(),
        ]);
    }

    /** Convertir des Tchin en argent, sur le solde du pays choisi, sans frais (17 oct. 2026). */
    public function convertir(Request $request)
    {
        $data = $request->validate(['pays' => 'required|string|size:2', 'fcfa' => 'required|integer|min:1|max:100000000']);
        try {
            $r = Cashbacks::convertir($request->user(), strtoupper($data['pays']), (int) $data['fcfa']);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true] + $r);
    }

    /** Gratter une carte : ses Tchin sur la carte cadeau (une seule fois). */
    public function gratter(Request $request, int $carte)
    {
        $tchin = Cashbacks::gratter($request->user(), $carte);
        if ($tchin === null) {
            return response()->json(['ok' => false, 'message' => 'Cette carte est déjà grattée.'], 409);
        }

        $c = Cashback::find($carte);

        return response()->json(['ok' => true, 'tchin' => $tchin, 'solde' => (int) $request->user()->fresh()->solde_tchin,
            'libelle' => $c?->libelle ?: 'Cashback', 'base' => (int) ($c?->base_xof ?? 0)]);
    }
}
