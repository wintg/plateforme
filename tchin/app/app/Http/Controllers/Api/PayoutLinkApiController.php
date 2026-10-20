<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LienRetrait;
use App\Services\LiensRetrait;
use Illuminate\Http\Request;

/**
 * « Recevoir » (19 oct. 2026) : le marchand envoie de l'argent à son client, qui choisit lui-même où
 * le recevoir dans la feuille de Tchin (TchinPay.receive({ token })) : pays, réseau et numéro, ou son
 * adresse crypto. C'est un lien de retrait (App\Services\LiensRetrait) créé par l'API : le solde du
 * marchand est débité au retrait, frais déduits du montant ; un lien ne sert qu'une fois.
 */
class PayoutLinkApiController extends Controller
{
    protected function app(Request $request)
    {
        return $request->attributes->get('apiApp');
    }

    public function store(Request $request)
    {
        $app = $this->app($request);
        $d = $request->validate([
            'amount'         => 'required|numeric|min:0.000001|max:100000000',       // en F CFA (au choix du client)
            // Ancienne forme, gardée : le moyen imposé par le marchand (country = Mobile Money, currency = crypto).
            'country'        => 'nullable|string|size:2',
            'currency'       => 'nullable|string|max:8',
            'customer_email' => 'nullable|email:rfc|max:160',                         // facultatif : le lien part aussi par e-mail
            'message'        => 'nullable|string|max:255',
            'title'          => 'nullable|string|max:80',
            'description'    => 'nullable|string|max:255',
            'callback_url'   => 'nullable|url|max:500',
            'external_ref'   => 'nullable|string|max:80',
            'env'            => 'nullable|in:test,live',
        ]);
        // Sans pays ni crypto : le client choisit dans la feuille (Mobile Money ou crypto), 19 oct. 2026.
        $moyen = ! empty($d['country']) ? 'momo' : (! empty($d['currency']) ? 'crypto' : 'choix');
        try {
            $l = LiensRetrait::enregistrer($app->user, [
                'moyen' => $moyen, 'pays' => $d['country'] ?? null, 'devise' => $d['currency'] ?? null,
                'montant' => $d['amount'], 'email' => $d['customer_email'] ?? null, 'message' => $d['message'] ?? null,
                'titre' => $d['title'] ?? null, 'description' => $d['description'] ?? null,
                'env' => ($d['env'] ?? 'live') === 'live' ? 'live' : 'sandbox',
                'api_app_id' => $app->id, 'callback_url' => $d['callback_url'] ?? null, 'external_ref' => $d['external_ref'] ?? null,
            ]);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ouvrez la feuille avec ce token : TchinPay.receive({ token }).',
            'token'   => $l->token,
            'url'     => $l->url(),
            'payout'  => self::publique($l),
        ], 201);
    }

    public function show(Request $request, string $token)
    {
        $l = $this->trouver($request, $token);

        return $l ? response()->json(['success' => true, 'payout' => self::publique(LiensRetrait::suivre($l))])
            : response()->json(['success' => false, 'message' => 'Lien introuvable.'], 404);
    }

    public function cancel(Request $request, string $token)
    {
        $l = $this->trouver($request, $token);
        if (! $l) {
            return response()->json(['success' => false, 'message' => 'Lien introuvable.'], 404);
        }
        try {
            LiensRetrait::annuler($l);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'payout' => self::publique($l->fresh())]);
    }

    protected function trouver(Request $request, string $token): ?LienRetrait
    {
        return LienRetrait::where('token', $token)->where('user_id', $this->app($request)->user_id)->first();
    }

    /** La monnaie de ce qui part vers le client : XOF (Mobile Money) ou la crypto choisie. */
    public static function monnaieEnvoyee(LienRetrait $l): ?string
    {
        if ($l->moyen === 'choix') {
            $m = $l->beneficiaire['moyen'] ?? null;

            return $m === 'momo' ? 'XOF' : ($m === 'crypto' ? $l->devise : null);
        }

        return $l->moyen === 'momo' ? 'XOF' : $l->devise;
    }

    /** Ce que voit le marchand (réponse de l'API et webhook). */
    public static function publique(LienRetrait $l): array
    {
        return [
            'token'        => $l->token,
            'status'       => LiensRetrait::statutApi($l->statut),
            'method'       => ['momo' => 'mobile_money', 'crypto' => 'crypto'][$l->moyen === 'choix' ? ($l->beneficiaire['moyen'] ?? '') : $l->moyen] ?? 'choice',
            'country'      => $l->pays,
            'currency'     => $l->moyen === 'crypto' ? $l->devise : 'XOF',
            'payout_currency' => self::monnaieEnvoyee($l),            // la monnaie de « fee » et « net »
            'amount'       => (float) $l->montant,
            'fee'          => $l->frais !== null ? (float) $l->frais : null,
            'net'          => $l->net !== null ? (float) $l->net : null,
            'recipient'    => $l->beneficiaire,
            'mode'         => $l->test() ? 'test' : 'live',
            'external_ref' => $l->external_ref,
            'fail_reason'  => $l->motif,
            'url'          => $l->url(),
            'created_at'   => optional($l->created_at)->toIso8601String(),
            'paid_at'      => optional($l->retire_le)->toIso8601String(),
        ];
    }
}
