<?php

namespace App\Http\Controllers;

use App\Services\Deplacements;
use App\Support\ConfirmationRetrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * « Déplacer » entre ses soldes pays, depuis la fenêtre du tableau de bord
 * (App\Services\Deplacements : relevé tout de suite, PayDunya avec la règle du
 * jeton, frais de l'admin). Confirmé par le Tchin PIN ou la biométrie (2 oct. 2026).
 */
class TransferController extends Controller
{
    private static function regles(): array
    {
        return [
            'from'   => 'required|string|size:2|different:to',
            'to'     => 'required|string|size:2',
            'amount' => 'required|integer|min:1|max:100000000',
            'cle'    => 'required|string|min:16|max:64',
        ];
    }

    public function store(Request $request)
    {
        $v = Validator::make($request->all(), self::regles() + ConfirmationRetrait::regles(), ConfirmationRetrait::messages());
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }
        $data = $v->validated();
        if ($refus = ConfirmationRetrait::refus($request->user(), 'deplacer', $data)) {
            return $refus;
        }

        try {
            $r = Deplacements::deplacer($request->user(), $data['from'], $data['to'], (int) $data['amount'], $data['cle']);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true] + $r);
    }

    /** Le défi biométrique de CE déplacement (null : l'appareil n'a pas la biométrie). */
    public function defi(Request $request)
    {
        $options = ConfirmationRetrait::defi($request->user(), 'deplacer', $request->validate(self::regles()));

        return response()->json(['ok' => $options !== null, 'options' => $options]);
    }
}
