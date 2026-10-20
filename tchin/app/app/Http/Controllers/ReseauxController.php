<?php

namespace App\Http\Controllers;

use App\Services\OperatorStatus;
use Illuminate\Support\Facades\Cache;

/**
 * La santé des réseaux en direct (27 sept. 2026) : ce qui encaisse (payin) et ce
 * qui verse (payout), là, maintenant. Relue toutes les 30 s par les fenêtres
 * (<x-reseaux-direct />) pour griser ce qui ne marche pas ; gardée 10 s.
 */
class ReseauxController extends Controller
{
    public function etat()
    {
        return response()->json(Cache::remember('reseaux_etat_json', 10, fn () => OperatorStatus::instantane()));
    }
}
