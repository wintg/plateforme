<?php

namespace App\Http\Controllers;

use App\Models\RetraitArgent;
use App\Services\RetraitsArgent;
use App\Support\ConfirmationRetrait;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/** Les retraits Mobile Money depuis la fenêtre Retrait (App\Services\RetraitsArgent). */
class RetraitArgentController extends Controller
{
    private static function regles(): array
    {
        return [
            'source'    => 'required|string|size:2',
            'reception' => 'required|string|size:2',
            'methode'   => 'required|string|max:40',
            'telephone' => 'required|string|max:20',
            'montant'   => 'required|integer|min:1|max:100000000',
            'cle'       => 'required|string|min:16|max:64',
        ];
    }

    public function store(Request $request)
    {
        // En JSON (la fenêtre affiche le message) : hors « api/* », une erreur redirigeait.
        $v = \Illuminate\Support\Facades\Validator::make($request->all(), self::regles() + ConfirmationRetrait::regles(), ConfirmationRetrait::messages());
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }
        $data = $v->validated();

        // Le Tchin PIN (ou la biométrie) d'abord (30 sept. 2026).
        if ($refus = ConfirmationRetrait::refus($request->user(), 'argent', $data)) {
            return $refus;
        }
        try {
            $r = RetraitsArgent::demander($request->user(), Arr::except($data, ['pin', 'bio']));
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true] + RetraitsArgent::etat($r));
    }

    /** Le défi biométrique de CE retrait ; ok = false si l'appareil n'a pas la biométrie. */
    public function defi(Request $request)
    {
        $options = ConfirmationRetrait::defi($request->user(), 'argent', $request->validate(self::regles()));

        return response()->json(['ok' => $options !== null, 'options' => $options]);
    }

    /** La fenêtre suit le retrait ; toutes les 10 s au plus, elle le relance (en file, sans attendre PayDunya ici). */
    public function etat(Request $request, string $jeton)
    {
        $r = RetraitArgent::where('jeton', $jeton)->where('user_id', $request->user()->id)->firstOrFail();
        if ($r->statut === 'en_cours' && $r->updated_at->lt(now()->subSeconds(10)) && Cache::add('retrait_etat_'.$r->id, 1, 10)) {
            \App\Jobs\AvancerRetraitArgent::dispatch($r->id);
        }

        return response()->json(RetraitsArgent::etat($r));
    }
}
