<?php

namespace App\Http\Controllers;

use App\Jobs\AvancerLot;
use App\Models\EnvoiMultiple;
use App\Services\EnvoisMultiples;
use App\Support\ConfirmationRetrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

/**
 * Le multi-envoi depuis la fenêtre du tableau de bord (App\Services\EnvoisMultiples).
 * Depuis le 2 oct. 2026 : les 4 cryptos (TRX, USDT, BNB, SOL) et le Tchin PIN (ou la biométrie).
 */
class EnvoiMultipleController extends Controller
{
    private static function regles(): array
    {
        return [
            'genre'               => 'required|in:argent,crypto',
            'devise'              => 'nullable|string|in:TRX,USDT,BNB,SOL',
            'cle'                 => 'required|string|min:16|max:64',
            'lignes'              => 'required|array|min:1|max:'.EnvoisMultiples::MAX_LIGNES,
            'lignes.*.montant'    => 'required|numeric|min:0',
            'lignes.*.adresse'    => 'nullable|string|max:64',
            'lignes.*.pays'       => 'nullable|string|size:2',
            'lignes.*.methode'    => 'nullable|string|max:40',
            'lignes.*.telephone'  => 'nullable|string|max:20',
        ];
    }

    public function store(Request $request)
    {
        $v = Validator::make($request->all(), self::regles() + ConfirmationRetrait::regles() + [
            // Ce que la fenêtre a montré (USDT, BNB, SOL : le réseau a pu devenir plus cher depuis).
            'recu' => 'nullable|numeric|min:0',
        ], ConfirmationRetrait::messages());
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }
        $data = $v->validated();
        if ($refus = ConfirmationRetrait::refus($request->user(), 'multi', $data)) {
            return $refus;
        }

        try {
            $lot = $data['genre'] === 'crypto'
                ? EnvoisMultiples::demanderCrypto($request->user(), $data['lignes'], $data['cle'], strtoupper((string) ($data['devise'] ?? 'TRX')),
                    isset($data['recu']) ? (float) $data['recu'] : null)
                : EnvoisMultiples::demanderArgent($request->user(), $data['lignes'], $data['cle']);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true] + EnvoisMultiples::etat($lot));
    }

    /** Le défi biométrique de CE multi-envoi (null : l'appareil n'a pas la biométrie). */
    public function defi(Request $request)
    {
        $options = ConfirmationRetrait::defi($request->user(), 'multi', $request->validate(self::regles()));

        return response()->json(['ok' => $options !== null, 'options' => $options]);
    }

    /**
     * Le résumé avant d'envoyer, calculé par le serveur (rien n'est débité) :
     * ce que reçoit chaque destinataire, les frais pris dedans et, en Mobile
     * Money, les transferts entre soldes qui couvriront l'envoi.
     */
    public function devis(Request $request)
    {
        $data = $request->validate([
            'genre'               => 'required|in:argent,crypto',
            'devise'              => 'nullable|string|in:TRX,USDT,BNB,SOL',
            'lignes'              => 'required|array|min:1|max:'.EnvoisMultiples::MAX_LIGNES,
            'lignes.*.montant'    => 'required|numeric|min:0',
            'lignes.*.adresse'    => 'nullable|string|max:64',
            'lignes.*.pays'       => 'nullable|string|size:2',
            'lignes.*.methode'    => 'nullable|string|max:40',
            'lignes.*.telephone'  => 'nullable|string|max:20',
        ]);

        try {
            if ($data['genre'] === 'crypto') {
                $plan = EnvoisMultiples::planCrypto($request->user(), $data['lignes'], strtoupper((string) ($data['devise'] ?? 'TRX')));
                $lignes = array_map(fn ($p) => ['montant' => $p['montant'], 'frais' => $p['frais'], 'activation' => $p['activation'], 'recu' => $p['envoye']], $plan['lignes']);
                $transferts = [];
            } else {
                $plan = EnvoisMultiples::planArgent($request->user(), $data['lignes']);
                $lignes = array_map(fn ($p) => ['montant' => $p['montant'], 'frais' => $p['frais'], 'frais_transfert' => $p['frais_transfert'],
                    'frais_reseau' => $p['frais_reseau'], 'recu' => $p['net'], 'parts' => $p['parts']], $plan['lignes']);
                $transferts = $plan['transferts'];
            }
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'lignes' => $lignes, 'transferts' => $transferts,
            'taux_transfert' => $plan['taux_transfert'] ?? 0, 'total' => $plan['total'], 'frais' => $plan['frais'], 'recu' => $plan['recu']]);
    }

    /** La fenêtre suit le lot ; toutes les 8 s au plus, elle le relance (en file). */
    public function etat(Request $request, string $jeton)
    {
        $lot = EnvoiMultiple::where('jeton', $jeton)->where('user_id', $request->user()->id)->firstOrFail();
        if ($lot->statut === 'en_cours' && $lot->updated_at->lt(now()->subSeconds(8)) && Cache::add('lot_etat_'.$lot->id, 1, 8)) {
            AvancerLot::dispatch($lot->id);
        }

        return response()->json(EnvoisMultiples::etat($lot));
    }
}
