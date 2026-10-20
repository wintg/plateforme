<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Services\Subscriptions;
use Illuminate\Http\Request;

/**
 * API des abonnements récurrents.
 *
 * Le marchand crée l'abonnement avec le numéro de son client ; nous lançons
 * aussitôt le premier prélèvement, majoré des frais d'enregistrement, qui sert
 * à vérifier que ce moyen de paiement répond. Le client valide sur son
 * téléphone : l'abonnement passe alors « actif » et les échéances suivantes
 * partent toutes seules.
 */
class SubscriptionApiController extends Controller
{
    protected function app(Request $request)
    {
        return $request->attributes->get('apiApp');
    }

    protected function find(Request $request, string $reference): ?Subscription
    {
        return Subscription::where('reference', $reference)
            ->where('user_id', $this->app($request)->user_id)
            ->first();
    }

    /* ===================== CRÉATION ===================== */

    public function store(Request $request)
    {
        $app = $this->app($request);

        // v2 (19 oct. 2026) : sans le numéro du client, l'abonnement s'ouvre dans la feuille de paiement
        // (kit tchin-pay.js) : le client donne son accord et choisit Mobile Money, compte Tchin ou crypto.
        if (! $request->filled('customer_phone')) {
            $data = $request->validate([
                'plan_name'        => 'required|string|max:120',
                'description'      => 'nullable|string|max:500',
                'amount'           => 'required|integer|min:200|max:100000000',
                'interval'         => 'required|in:monthly,quarterly,biannual,yearly',
                'customer_name'    => 'nullable|string|max:120',
                'customer_email'   => 'nullable|email|max:160',
                'external_ref'     => 'nullable|string|max:80',
                'fees_on_customer' => 'nullable|boolean',
                'remind_email'     => 'nullable|boolean',
                'callback_url'     => 'nullable|url|max:500',
                'return_url'       => 'nullable|url|max:500',
                'env'              => 'nullable|in:test,live',
            ]);
            $data['env'] = ($data['env'] ?? 'live') === 'live' ? 'live' : 'sandbox';
            [$sub, $lien] = Subscriptions::creerV2($app, $data);

            return response()->json([
                'success'      => true,
                'message'      => 'Ouvrez la feuille de paiement avec ce token : TchinPay.open({ token }).',
                'token'        => $lien->token,
                'payment_url'  => $lien->url(),
                'subscription' => $sub->fresh()->toPublicArray(),
            ], 201);
        }

        $data = $request->validate([
            'plan_name'        => 'required|string|max:120',
            'description'      => 'nullable|string|max:500',
            'amount'           => 'required|integer|min:200|max:100000000',
            'interval'         => 'required|in:monthly,quarterly,biannual,yearly',
            'country'          => 'required|string|size:2',
            'method'           => 'required|string|max:60',
            'customer_phone'   => 'required|string|max:24',
            'customer_name'    => 'nullable|string|max:120',
            'customer_email'   => 'nullable|email|max:160',
            'external_ref'     => 'nullable|string|max:80',
            'fees_on_customer' => 'nullable|boolean',
            'remind_email'     => 'nullable|boolean',
            'callback_url'     => 'nullable|url|max:500',
            'return_url'       => 'nullable|url|max:500',
            'env'              => 'nullable|in:test,live',
        ]);

        $pays = strtoupper($data['country']);

        // Seuls les opérateurs à confirmation par téléphone peuvent être débités
        // sans le client devant l'écran. On refuse tout de suite plutôt que de
        // laisser chaque échéance échouer.
        if (! Subscriptions::isChargeable($pays, $data['method'])) {
            return response()->json([
                'success' => false,
                'message' => "Ce moyen de paiement ne permet pas le prélèvement automatique : il exige la présence du client à chaque échéance.",
                'chargeable_methods' => Subscriptions::chargeableMethods($pays),
            ], 422);
        }

        $data['env'] = ($data['env'] ?? 'live') === 'live' ? 'live' : 'sandbox';
        $sub = Subscriptions::create($app, $data + ['country' => $pays]);

        // Premier prélèvement : montant + frais d'enregistrement.
        $res = Subscriptions::charge($sub, 1);

        return response()->json([
            'success'      => $res['ok'],
            'message'      => $res['ok']
                ? 'Demande de confirmation envoyée au client. L’abonnement s’activera dès qu’il aura validé.'
                : $res['message'],
            'subscription' => $sub->fresh()->toPublicArray(),
            'first_charge' => [
                'amount'    => $sub->amountForPeriod(1),
                'setup_fee' => (int) $sub->setup_fee,
                'note'      => 'Les frais d’enregistrement vérifient le moyen de paiement. Ils ne sont pas remboursés.',
            ],
        ], $res['ok'] ? 201 : 402);
    }

    /* ===================== LECTURE ===================== */

    public function index(Request $request)
    {
        $q = Subscription::where('user_id', $this->app($request)->user_id);

        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }

        $abos = $q->latest('id')->limit(min((int) $request->query('limit', 50), 200))->get();

        return response()->json([
            'success' => true,
            'count'   => $abos->count(),
            'data'    => $abos->map->toPublicArray(),
        ]);
    }

    public function show(Request $request, string $reference)
    {
        $sub = $this->find($request, $reference);

        return $sub
            ? response()->json(['success' => true, 'subscription' => $sub->toPublicArray()])
            : response()->json(['success' => false, 'message' => 'Abonnement introuvable.'], 404);
    }

    public function charges(Request $request, string $reference)
    {
        $sub = $this->find($request, $reference);
        if (! $sub) {
            return response()->json(['success' => false, 'message' => 'Abonnement introuvable.'], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $sub->charges()->latest('id')->limit(100)->get()->map(fn ($c) => [
                'period'        => $c->period_no,
                'attempt'       => $c->attempt_no,
                'status'        => $c->status,
                'amount'        => (int) $c->amount,
                'setup_fee'     => (int) $c->setup_fee,
                'token'         => $c->transaction?->provider_token,
                'error'         => $c->error,
                'scheduled_for' => optional($c->scheduled_for)->toIso8601String(),
                'charged_at'    => optional($c->charged_at)->toIso8601String(),
            ]),
        ]);
    }

    /* ===================== RÉSILIATION ===================== */

    public function cancel(Request $request, string $reference)
    {
        $sub = $this->find($request, $reference);
        if (! $sub) {
            return response()->json(['success' => false, 'message' => 'Abonnement introuvable.'], 404);
        }

        $raison = (string) $request->input('reason', 'Résilié par le marchand');
        Subscriptions::cancel($sub, $raison);

        return response()->json([
            'success'      => true,
            'message'      => 'Abonnement résilié. La période déjà payée reste acquise au client — aucun remboursement.',
            'subscription' => $sub->fresh()->toPublicArray(),
        ]);
    }
}
