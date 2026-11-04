<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CountryBalance;
use App\Models\PaymentLink;
use App\Models\Transaction;
use App\Services\Checkout;
use App\Services\Paydunya;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicApiController extends Controller
{
    /* ===================== ENCAISSEMENT ===================== */

    public function createPayment(Request $request)
    {
        $app = $request->attributes->get('apiApp');

        // Les clients (ex. Bubble) envoient parfois les champs optionnels vides, avec un
        // espace, ou un placeholder non remplacé (<return_url>) lors de l'initialisation.
        // On nettoie : tout ce qui n'est pas une vraie valeur devient null.
        foreach (['description', 'env', 'return_url', 'cancel_url', 'callback_url'] as $opt) {
            $v = $request->input($opt);
            if (! is_string($v) || trim($v) === '' || str_starts_with(trim($v), '<')) {
                $request->merge([$opt => null]);
            }
        }
        // Les URLs invalides (non http) sont ignorées plutôt que de bloquer la requête.
        foreach (['return_url', 'cancel_url', 'callback_url'] as $u) {
            $v = $request->input($u);
            if ($v !== null && ! filter_var($v, FILTER_VALIDATE_URL)) {
                $request->merge([$u => null]);
            }
        }

        $data = $request->validate([
            'amount'         => 'required|integer|min:100|max:100000000',
            'description'    => 'nullable|string|max:255',
            'env'            => 'nullable|in:test,live',
            'return_url'     => 'nullable|string|max:500',
            'cancel_url'     => 'nullable|string|max:500',
            'callback_url'   => 'nullable|string|max:500',
            'fees_on_customer' => 'nullable|boolean',
        ]);

        // L'API expose test/live ; en interne l'app utilise sandbox/live.
        $env = (($data['env'] ?? 'test') === 'live') ? 'live' : 'sandbox';

        do {
            $token = Str::lower(Str::random(14));
        } while (PaymentLink::where('token', $token)->exists());

        $link = $app->user->paymentLinks()->create([
            'api_app_id'  => $app->id,
            'token'       => $token,
            'title'       => $data['description'] ?? 'Paiement',
            'description' => $data['description'] ?? null,
            'amount'      => $data['amount'],
            'is_fixed'    => true,
            'fees_on_customer' => $request->boolean('fees_on_customer', (bool) $app->fees_on_customer),
            'env'         => $env,
            'active'      => true,
            'return_url'  => $data['return_url'] ?? null,
            'cancel_url'  => $data['cancel_url'] ?? null,
            'callback_url' => $data['callback_url'] ?? $app->webhook_url,
            // Les moyens que l'application accepte (2 oct. 2026) : momo, crypto ou both.
            'payment_methods' => $app->moyensPaiement(),
            // D'où vient le paiement (4 nov. 2026) : WooCommerce ou un bouton WordPress (l'extension Tchin) ; sinon
            // le genre reste « encaissement » (la colonne ne peut pas être vide).
        ] + (($origine = \App\Support\Canaux::origine($request, $data['description'] ?? null)) ? ['kind' => $origine] : []));

        return response()->json([
            'success'     => true,
            'token'       => $link->token,
            'payment_url' => $link->url(),
            // test ou live, comme partout ailleurs dans l'API (le nom interne « sandbox » ne sort plus, 3 nov. 2026).
            'env'         => $env === 'live' ? 'live' : 'test',
        ]);
    }

    /** Vérifier l'état d'un paiement (par token) — équivalent d'un "check status". */
    public function paymentStatus(Request $request, string $token)
    {
        $app = $request->attributes->get('apiApp');

        $link = PaymentLink::where('token', $token)->where('api_app_id', $app->id)->first();
        if (! $link) {
            return response()->json(['success' => false, 'message' => 'Paiement introuvable.'], 404);
        }

        // Un paiement en crypto en attente : on regarde l'adresse tout de suite (au plus toutes les 4 s).
        $crypto = \App\Models\PaiementCrypto::where('payment_link_id', $link->id)->latest('id')->first();
        if ($crypto && $crypto->statut === 'attente') {
            $crypto = \App\Services\PaiementsCrypto::verifier($crypto);
        }
        $tx = Transaction::where('payment_link_id', $link->id)->latest('id')->first();
        $status = $tx->status ?? 'pending'; // pending / completed / failed / cancelled

        return response()->json(array_filter([
            'success'  => true,
            'token'    => $link->token,
            'status'   => $status,
            'amount'   => (int) $link->amount,
            'currency' => 'XOF',
            'env'      => $link->env === 'sandbox' ? 'test' : 'live',
            'customer' => $tx ? [
                'name'  => $tx->customer_name,
                'email' => $tx->customer_email,
                'phone' => $tx->customer_phone,
            ] : null,
            // Ajoutés le 2 oct. 2026 (sans rien enlever) : le moyen, et le paiement en crypto s'il y en a un.
            'method'   => $tx?->method,
            'crypto'   => $crypto ? \App\Services\PaiementsCrypto::etat($crypto) : null,
        ], fn ($v, $k) => ! in_array($k, ['method', 'crypto'], true) || $v !== null, ARRAY_FILTER_USE_BOTH));
    }

    /**
     * Les moyens de paiement, LUS EN BASE (table payment_methods, celle de l'administration
     * et de la page Tarifs), pour les pays où Tchin travaille (Togo, Bénin, Burkina Faso),
     * avec leur disponibilité du moment et leurs tarifs. Depuis le 2 oct. 2026 ; les champs
     * d'avant sont tous gardés (code, name, flow, needs_otp, available, payout_available,
     * subscription_eligible), de nouveaux s'ajoutent.
     *
     * ?for=subscription : seulement les moyens prélevables sans le client.
     * ?for=payout       : seulement ceux qui peuvent RECEVOIR un versement.
     */
    public function paymentMethods(Request $request)
    {
        $app = $request->attributes->get('apiApp');
        $pour = (string) $request->query('for');
        $abo  = $pour === 'subscription';
        $sortie = $pour === 'payout';
        $out = [];

        $parPays = \App\Models\PaymentMethod::where('type', 'mobile_money')->where('active', true)
            ->whereIn('country', \App\Support\Pays::codes())->orderBy('position')->get()->groupBy('country');
        foreach (\App\Support\Pays::actifs() as $c) {
            $cc = $c['code'];
            $out[] = [
                'country'      => $cc,
                'country_name' => $c['name'],
                'dial'         => $c['dial'] ?? null,
                'methods'      => collect($parPays[$cc] ?? [])->map(fn ($m) => [
                    'code'      => $m->code,
                    'name'      => $m->name,
                    'type'      => 'mobile_money',
                    'logo'      => $m->img ? asset(str_starts_with($m->img, '/') ? ltrim($m->img, '/') : 'images/operators/'.$m->img) : null,
                    // flow : comment finaliser le paiement en mode direct (sans redirection Tchin).
                    //  - push     : le client valide sur son téléphone (rien à saisir de plus)
                    //  - otp      : le client compose un code USSD et saisit l'OTP reçu (needs_otp=true)
                    //  - redirect : rediriger le client vers redirect_url (Wave, Orange Money QR…)
                    'flow'      => $m->flow ?: 'push',
                    'needs_otp' => $m->flow === 'otp',
                    'ussd'      => $m->meta['ussd'] ?? null,
                    'otp_hint'  => $m->meta['otp_hint'] ?? null,
                    // Les deux sens sont distincts chez notre fournisseur : l'un peut être
                    // coupé pendant que l'autre fonctionne. On donne les deux états.
                    'payin'            => (bool) $m->payin,
                    'payout'           => (bool) $m->payout,
                    'available'        => (bool) $m->payin && \App\Services\OperatorStatus::available($m->code, true),
                    'payout_available' => (bool) $m->payout && \App\Services\OperatorStatus::availableForPayout($m->code),
                    // Les tarifs Tchin, en pour cent (page Tarifs ; vos frais personnalisés s'appliquent s'il y en a).
                    'payin_fee'        => $m->payin ? (float) $m->payin_fee : null,
                    'payout_fee'       => $m->payout ? (float) $m->payout_fee : null,
                    // Un abonnement se prélève sans le client : seuls les moyens à
                    // confirmation par téléphone (flow « push ») le permettent.
                    'subscription_eligible' => \App\Services\Subscriptions::isChargeable($cc, $m->code),
                ])
                ->when($abo, fn ($col) => $col->where('subscription_eligible', true))
                ->when($sortie, fn ($col) => $col->where('payout_available', true))
                ->values()->all(),
            ];
        }

        // Une application d'avant le 2 oct. 2026 garde ses anciens pays pendant la transition,
        // exactement comme avant (config), marqués « deprecated » avec la date de fin.
        if ($app && $app->enTransition()) {
            $fin = \App\Models\ApiApp::finTransition()->toDateString();
            $countries = collect(config('operators.countries'))->keyBy('code');
            foreach (config('operators.methods') as $cc => $list) {
                if (\App\Support\Pays::actif($cc)) {
                    continue;
                }
                $out[] = [
                    'country'      => $cc,
                    'country_name' => $countries[$cc]['name'] ?? $cc,
                    'dial'         => $countries[$cc]['dial'] ?? null,
                    'deprecated'   => true,
                    'available_until' => $fin,
                    'methods'      => collect($list)->map(fn ($m) => [
                        'code'      => $m['code'],
                        'name'      => $m['name'],
                        'type'      => 'mobile_money',
                        'flow'      => $m['flow'] ?? 'push',
                        'needs_otp' => ($m['flow'] ?? '') === 'otp',
                        'available'        => \App\Services\OperatorStatus::available($m['code'], (bool) $m['active']),
                        'payout_available' => (bool) $m['active'] && \App\Services\OperatorStatus::availableForPayout($m['code']),
                        'subscription_eligible' => \App\Services\Subscriptions::isChargeable($cc, $m['code']),
                    ])
                    ->when($abo, fn ($col) => $col->where('subscription_eligible', true))
                    ->when($sortie, fn ($col) => $col->where('payout_available', true))
                    ->values()->all(),
                ];
            }
        }

        // La crypto (2 oct. 2026) : si l'application l'accepte, les cryptos ouvertes, lues en base.
        $cryptos = [];
        if ($app && $app->moyen_crypto && \App\Models\ApiApp::CRYPTO_PRET && ! $abo) {
            foreach (\App\Services\PaiementsCrypto::DEVISES as $d) {
                $moyen = \App\Services\DepotsCrypto::moyen($d, $app->user?->country);
                $cryptos[] = [
                    'code'       => $d,
                    'name'       => \App\Services\DepotsCrypto::DEVISES[$d]['nom'],
                    'type'       => 'crypto',
                    'network'    => ['USDT' => 'TRON (TRC-20)', 'TRX' => 'TRON', 'BNB' => 'BNB Smart Chain', 'SOL' => 'Solana', 'GRAM' => 'TON'][$d] ?? $d,
                    'logo'       => \App\Services\DepotsCrypto::logo($d),
                    'available'  => \App\Services\DepotsCrypto::ouvert($d),
                    'payout_available' => \App\Services\RetraitsChaines::ouvert($d) || ($d === 'TRX' && \App\Services\RetraitsCrypto::adresse() !== null),
                    'payin_fee'  => $moyen ? (float) $moyen->payin_fee : null,
                    'payout_fee' => $moyen ? (float) $moyen->payout_fee : null,
                    'minimum'    => \App\Services\DepotsCrypto::minimum($d),
                ];
            }
            if ($sortie) {
                $cryptos = array_values(array_filter($cryptos, fn ($c) => $c['payout_available']));
            }
        }

        return response()->json(['success' => true, 'countries' => $out] + ($cryptos ? ['cryptos' => $cryptos] : []) + ($app ? ['app' => $app->reglages()] : []));
    }

    /**
     * PAIEMENT DIRECT (SoftPay) — le marchand a construit SA page et déclenche la charge lui-même,
     * sans rediriger le client vers la page hébergée Tchin. À appeler après POST /payments (le token).
     * Il gère ensuite le résultat selon "action" : confirm_on_phone / redirect / otp_required.
     */
    public function chargePayment(Request $request, string $token, Checkout $checkout)
    {
        $app = $request->attributes->get('apiApp');

        $link = PaymentLink::where('token', $token)->where('api_app_id', $app->id)->first();
        if (! $link || ! $link->active) {
            return response()->json(['success' => false, 'message' => 'Paiement introuvable.'], 404);
        }

        $rules = [
            'country'        => 'required|string|size:2',
            'operator'       => 'required|string|max:60',
            'phone'          => 'required|string|max:20',
            'customer_name'  => 'nullable|string|max:80',
            'customer_email' => 'nullable|email|max:120',
        ];
        if ($link->isSandbox()) {
            $rules['password'] = 'required|string|max:60'; // mot de passe du compte test PayDunya
        } else {
            $rules['otp'] = 'nullable|string|max:12';
        }
        $data = $request->validate($rules);

        // Mobile Money refusé par l'application (réglages, 2 oct. 2026).
        if (! ($app->moyen_momo ?? true)) {
            return response()->json(['success' => false, 'message' => 'Cette application n’accepte pas le Mobile Money.'], 422);
        }
        // L'opérateur doit exister ET appartenir au pays demandé : en base (payment_methods), pays actif, encaissement ouvert.
        $data['country'] = strtoupper($data['country']);
        $connu = \App\Support\Pays::actif($data['country'])
            ? \App\Models\PaymentMethod::where('type', 'mobile_money')->where('country', $data['country'])->where('code', $data['operator'])
                ->where('active', true)->where('payin', true)->exists()
            : in_array($data['country'], $app->paysPermis(), true)
                && in_array($data['operator'], collect(config('operators.methods.'.$data['country'], []))->pluck('code')->all(), true);
        if (! $connu) {
            return response()->json(['success' => false, 'message' => "Opérateur « {$data['operator']} » indisponible pour le pays {$data['country']}."], 422);
        }

        $result = $checkout->charge($link, [
            'country'    => $data['country'],
            'method'     => $data['operator'],
            'phone'      => $data['phone'],
            'otp'        => $data['otp'] ?? null,
            'password'   => $data['password'] ?? null,
            'name'       => $data['customer_name'] ?? null,
            'email'      => $data['customer_email'] ?? null,
            // Les paiements créés via l'API sont toujours à montant fixe.
            'return_url' => $this->merchantReturn($link, 'success'),
            'cancel_url' => $this->merchantReturn($link, 'cancel'),
        ]);

        $ok = (bool) ($result['ok'] ?? false);
        $payload = [
            'success' => $ok,
            'token'   => $link->token,
            'status'  => ($result['status'] ?? 'failed') === 'completed' ? 'completed' : ($ok ? 'pending' : 'failed'),
        ];
        foreach (['action', 'redirect_url', 'message'] as $k) {
            if (! empty($result[$k])) {
                $payload[$k] = $result[$k];
            }
        }

        $code = $ok ? 200 : (($result['action'] ?? '') === 'otp_required' ? 422 : 400);

        return response()->json($payload, $code);
    }

    /* ===================== CRYPTO (sans redirection) ===================== */

    /**
     * Payer une commande en crypto sans quitter le site du marchand (2 oct. 2026) : le montant
     * UNIQUE à envoyer et l'adresse. Le marchand l'affiche ; le paiement passe tout seul quand le
     * virement arrive (webhook, GET /payments/{token}/status ou …/crypto/{payment_id}).
     */
    public function cryptoPayment(Request $request, string $token)
    {
        $app = $request->attributes->get('apiApp');
        $link = PaymentLink::where('token', $token)->where('api_app_id', $app->id)->first();
        if (! $link || ! $link->active) {
            return response()->json(['success' => false, 'message' => 'Paiement introuvable.'], 404);
        }
        $data = $request->validate(['currency' => 'required|string|in:USDT,TRX,BNB,SOL,usdt,trx,bnb,sol']);
        try {
            $p = \App\Services\PaiementsCrypto::creer($link, strtoupper($data['currency']));
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'token' => $link->token] + \App\Services\PaiementsCrypto::etat($p));
    }

    public function cryptoPaymentStatus(Request $request, string $token, string $payment)
    {
        $app = $request->attributes->get('apiApp');
        $p = $this->paiementCrypto($app, $token, $payment);
        if (! $p) {
            return response()->json(['success' => false, 'message' => 'Paiement introuvable.'], 404);
        }

        return response()->json(['success' => true, 'token' => $token] + \App\Services\PaiementsCrypto::etat(\App\Services\PaiementsCrypto::verifier($p)));
    }

    /** Sandbox seulement : le paiement réussi, sans réseau ni argent (le webhook de test part). */
    public function cryptoPaymentSimulate(Request $request, string $token, string $payment)
    {
        $app = $request->attributes->get('apiApp');
        $p = $this->paiementCrypto($app, $token, $payment);
        if (! $p) {
            return response()->json(['success' => false, 'message' => 'Paiement introuvable.'], 404);
        }
        try {
            $p = \App\Services\PaiementsCrypto::simuler($p);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'token' => $token] + \App\Services\PaiementsCrypto::etat($p));
    }

    protected function paiementCrypto($app, string $token, string $jeton): ?\App\Models\PaiementCrypto
    {
        $link = PaymentLink::where('token', $token)->where('api_app_id', $app->id)->first();

        return $link ? \App\Models\PaiementCrypto::where('payment_link_id', $link->id)->where('jeton', $jeton)->first() : null;
    }

    /** URL de retour vers le site marchand (redirection opérateur type Wave), avec ?status=&token=. */
    protected function merchantReturn(PaymentLink $link, string $status): ?string
    {
        $base = $status === 'cancel' ? ($link->cancel_url ?: $link->return_url) : $link->return_url;
        if (! $base) {
            return null; // Checkout retombe alors sur la page /pay par défaut.
        }
        $sep = str_contains($base, '?') ? '&' : '?';

        return $base.$sep.'status='.$status.'&token='.$link->token;
    }

    /* ===================== DÉBOURSEMENT (live uniquement) ===================== */

    public function disburseInitiate(Request $request, Paydunya $paydunya)
    {
        $app = $request->attributes->get('apiApp');
        $data = $request->validate([
            'account_alias' => 'required|string|max:30',
            'amount'        => 'required|integer|min:200|max:100000000',
            'withdraw_mode' => 'required|string|max:40',
            'callback_url'  => 'nullable|url|max:255',
        ]);

        $country = Paydunya::withdrawCountry($data['withdraw_mode']);
        if (! $country) {
            return response()->json(['success' => false, 'message' => 'withdraw_mode non pris en charge.'], 400);
        }
        // Les pays de Tchin (Togo, Bénin, Burkina Faso) ; une application d'avant le 2 oct. 2026
        // garde ses anciens pays jusqu'à la fin de la transition.
        if (! in_array($country, $app->paysPermis(), true)) {
            return response()->json(['success' => false, 'message' => 'Pays '.$country.' non pris en charge : Tchin verse au Togo, au Bénin et au Burkina Faso.'], 400);
        }

        // Décaissement API : le montant demandé est ce que le DESTINATAIRE reçoit.
        // Les frais Tchin viennent EN PLUS et sont débités du solde du marchand.
        // (Règle inverse du retrait depuis le tableau de bord, où les frais sont
        // prélevés dans le montant saisi.)
        // Les N premiers décaissements d'un marchand parrainé sont offerts
        // (voir paydunya_fees.free_api_payouts).
        $sent  = (int) $data['amount'];
        $quote = \App\Services\FeeSchedule::quotePayout($sent, $country, $app->user_id, true);
        $fee   = (int) $quote['fee'];
        $debit = $sent + $fee;
        // Réglage de l'application (2 oct. 2026) : frais à la charge du destinataire → ils sont pris
        // DANS le montant (le destinataire reçoit montant − frais, le montant quitte votre solde).
        if ($app->retrait_frais_destinataire) {
            $debit = $sent;
            $sent = $sent - $fee;
            if ($sent < 100) {
                return response()->json(['success' => false, 'message' => 'Après les frais ('.$fee.' F), le destinataire recevrait moins de 100 F.'], 422);
            }
        }

        /*
         * Les six pays de l'UEMOA partagent la même monnaie : le solde d'un
         * seul d'entre eux ne doit pas faire échouer un décaissement. On
         * rapatrie ce qui manque depuis les autres soldes du marchand, au tarif
         * habituel du transfert entre soldes, avant de conclure au refus.
         *
         * Le Cameroun reste isolé : son franc CFA n'est pas celui de l'UEMOA.
         */
        // Contrôle d'intégrité : aucune transaction trafiquée, solde cohérent (App\Support\Sceau).
        if (! \App\Support\Sceau::compteSain($app->user_id)) {
            return response()->json(['success' => false, 'message' => 'Retrait suspendu par un contrôle de sécurité. Notre équipe vérifie votre compte, contactez le support.'], 423);
        }

        $renfort = app(\App\Services\Reequilibrage::class)->rassembler($app->user, $country, $debit);

        $balance = (int) optional($app->user->countryBalances()->where('country', $country)->first())->balance;
        if ($balance < $debit) {
            return response()->json([
                'success'   => false,
                'message'   => "Solde insuffisant sur le pays {$country}.",
                'balance'   => $balance,
                'required'  => $debit,
                'fee'       => $fee,
                // Ce qu'on a pu réunir malgré tout, pour que le marchand
                // comprenne les lignes de transfert apparues dans son historique.
                'available_zone' => \App\Services\Reequilibrage::disponible($app->user, $country),
                'rebalanced'     => $renfort['mouvements'] ?? [],
            ], 400);
        }

        $res = $paydunya->disburseInitiate([
            'account_alias' => $data['account_alias'],
            'amount'        => $sent,
            'withdraw_mode' => $data['withdraw_mode'],
            /*
              * Toujours la nôtre, jamais celle du marchand.
              *
              * PayDunya ne vérifie pas qu'une adresse répond : il la compare à
              * l'IPN déclarée sur notre compte et refuse tout le reste avec
              * « the callback is not accessible ». Transmettre l'adresse du
              * marchand faisait donc échouer tout décaissement dès qu'il
              * renseignait le paramètre — celui-là même que la documentation
              * lui présente. C'est nous qui le rappellerons, plus bas.
              */
             'callback_url'  => rtrim(config('tchin.url', 'https://tchin.tech'), '/').'/api/paydunya/ipn',
        ]);

        if (($res['response_code'] ?? null) === '00' && ! empty($res['disburse_token'])) {
            Transaction::create([
                'user_id'        => $app->user_id,
                'type'           => 'payout',
                'country'        => $country,
                'method'         => $data['withdraw_mode'],
                'method_name'    => Paydunya::withdrawCountry($data['withdraw_mode']) ? $data['withdraw_mode'] : $data['withdraw_mode'],
                'amount'         => $debit,
                'fee'            => $fee,
                'net'            => $sent,
                'customer_phone' => $data['account_alias'],
                'status'         => 'created',
                'env'            => 'live',
                'provider_token' => $res['disburse_token'],
                'credited'       => false,
                'source'         => 'api',
                // Où prévenir le marchand quand ce versement se résoudra.
                'api_app_id'     => $app->id,
                'callback_url'   => $data['callback_url'] ?? $app->webhook_url,
            ]);

            return response()->json(array_filter([
                'success'        => true,
                'disburse_token' => $res['disburse_token'],
                'country'        => $country,
                'amount'         => $sent,   // ce que le destinataire reçoit
                'fee'            => $fee,    // frais Tchin, en plus
                'debited'        => $debit,  // ce qui quitte votre solde
                // Présents seulement si on a dû puiser dans vos autres soldes.
                'rebalanced'     => $renfort['mouvements'] ?: null,
                'rebalance_fee'  => $renfort['frais'] ?: null,
            ], fn ($v) => $v !== null));
        }

        return response()->json(['success' => false, 'message' => $res['response_text'] ?? $res['error'] ?? 'Échec de l’initiation.', 'raw' => $res], 400);
    }

    public function disburseSubmit(Request $request, Paydunya $paydunya)
    {
        $app = $request->attributes->get('apiApp');
        $data = $request->validate(['disburse_token' => 'required|string|max:80']);

        $tx = Transaction::where('provider_token', $data['disburse_token'])
            ->where('user_id', $app->user_id)->where('type', 'payout')->first();
        if (! $tx) {
            return response()->json(['success' => false, 'message' => 'Déboursement introuvable.'], 404);
        }
        if ($tx->credited) {
            return response()->json(['success' => true, 'status' => 'success', 'message' => 'Déjà traité.']);
        }

        $res = $paydunya->disburseSubmit($data['disburse_token']);
        $rc = $res['response_code'] ?? null;
        // Pas de réponse de PayDunya (délai dépassé) : le versement a pu partir.
        // « En attente » : payouts:reconcile tranchera avec le vrai statut.
        $status = ! empty($res['sans_reponse']) ? 'pending' : ($res['status'] ?? ($rc === '00' ? 'success' : 'failed'));

        if ($rc === '00' && $status === 'success') {
            $this->finalizePayout($tx);
            \App\Services\Payments::webhookPayout($tx->fresh());

            return response()->json(['success' => true, 'status' => 'success', 'message' => $res['description'] ?? 'Déboursement réussi.', 'transaction_id' => $res['transaction_id'] ?? null]);
        }
        if ($status === 'pending') {
            $tx->update(['status' => 'pending']);

            return response()->json(['success' => true, 'status' => 'pending', 'message' => 'Déboursement en cours, vérifiez le statut.']);
        }

        $tx->update(['status' => 'failed']);
        \App\Services\Payments::webhookPayout($tx->fresh());

        return response()->json(['success' => false, 'status' => 'failed', 'message' => $res['description'] ?? $res['response_text'] ?? $res['error'] ?? 'Échec du déboursement.', 'raw' => $res], 400);
    }

    public function disburseStatus(Request $request, Paydunya $paydunya)
    {
        $app = $request->attributes->get('apiApp');
        $data = $request->validate(['disburse_token' => 'required|string|max:80']);

        $res = $paydunya->disburseStatus($data['disburse_token']);

        // Finalise le débit si la transaction est passée à success entre-temps.
        if (($res['status'] ?? null) === 'success') {
            $tx = Transaction::where('provider_token', $data['disburse_token'])
                ->where('user_id', $app->user_id)->where('type', 'payout')->first();
            if ($tx) {
                $this->finalizePayout($tx);
            }
        }

        return response()->json($res);
    }

    /* ===================== RETRAITS EN CRYPTO (2 oct. 2026) ===================== */

    /**
     * Envoyer de la crypto depuis le solde crypto du marchand (USDT TRC-20, TRX, BNB, SOL), envoi
     * automatique et sûr (mêmes moteurs que les retraits du tableau de bord : jamais deux fois,
     * remboursé si le réseau refuse). « reference » est la clé d'idempotence du marchand.
     * Frais (réglage de l'application) : à sa charge → l'adresse reçoit « amount » et les frais
     * s'ajoutent au débit ; au destinataire → « amount » quitte le solde, l'adresse reçoit moins.
     */
    public function cryptoPayout(Request $request)
    {
        $app = $request->attributes->get('apiApp');
        $data = $request->validate([
            'currency'     => 'required|string|in:USDT,TRX,BNB,SOL,GRAM,usdt,trx,bnb,sol,gram',
            'address'      => 'required|string|max:70',
            'amount'       => 'required|numeric|min:0.000001|max:1000000',
            'reference'    => 'required|string|min:1|max:100',
            'callback_url' => 'nullable|url|max:255',
        ]);
        $u = $app->user;
        $devise = strtoupper($data['currency']);
        $adresse = trim($data['address']);
        $montant = round((float) $data['amount'], 6);
        $cle = 'api'.$app->id.'-'.substr(hash('sha256', $data['reference']), 0, 40);
        if ($deja = \App\Models\RetraitCrypto::where('user_id', $u->id)->where('cle', $cle)->first()) {
            return response()->json(['success' => true] + $this->etatRetraitCrypto($deja, $data['reference']));
        }

        try {
            if (! $app->retrait_frais_destinataire) {
                $montant = $this->brutPourNet($u, $devise, $adresse, $montant);
            }
            $r = $devise === 'TRX'
                ? \App\Services\RetraitsCrypto::demander($u, $montant, $adresse, $cle)
                : \App\Services\RetraitsChaines::demander($u, $devise, $montant, $adresse, $cle, null);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        // Relié à l'application : son webhook sera appelé quand le retrait se résoudra.
        if ($r->transaction_id) {
            Transaction::whereKey($r->transaction_id)->update(['api_app_id' => $app->id, 'callback_url' => $data['callback_url'] ?? $app->webhook_url, 'source' => 'api']);
            \App\Support\Sceau::sceller($r->transaction_id);
        }

        return response()->json(['success' => true] + $this->etatRetraitCrypto($r->fresh(), $data['reference']));
    }

    public function cryptoPayoutStatus(Request $request, string $payout)
    {
        $app = $request->attributes->get('apiApp');
        $r = \App\Models\RetraitCrypto::where('jeton', $payout)->where('user_id', $app->user_id)->where('cle', 'like', 'api'.$app->id.'-%')->first();
        if (! $r) {
            return response()->json(['success' => false, 'message' => 'Retrait introuvable.'], 404);
        }
        $r = $r->devise === 'TRX' ? \App\Services\RetraitsCrypto::verifierVite($r) : \App\Services\RetraitsChaines::verifierVite($r);

        return response()->json(['success' => true] + $this->etatRetraitCrypto($r, null));
    }

    /** Frais à la charge du marchand : le montant à débiter pour que l'adresse reçoive $net (au millionième près, vers le haut). */
    protected function brutPourNet(\App\Models\User $u, string $devise, string $adresse, float $net): float
    {
        $haut = fn (float $x) => ceil(round($x * 1_000_000, 3)) / 1_000_000;
        if ($devise === 'TRX') {
            if (! \App\Support\Tron::adresseValide($adresse)) {
                return $net; // le moteur dira pourquoi
            }
            $active = \App\Support\Tron::compteActive($adresse);
            if ($active === null) {
                throw new \DomainException('Le réseau TRON ne répond pas. Réessayez dans un instant.');
            }
            $fixe = \App\Services\RetraitsCrypto::reseau() + ($active ? 0 : \App\Services\RetraitsCrypto::activation());
            $taux = \App\Services\RetraitsCrypto::tauxFrais($u);

            return max($haut(($net + $fixe) / (1 - $taux)), $haut($net + $fixe + \App\Services\RetraitsCrypto::fraisMinimum($u)));
        }
        if (! \App\Services\RetraitsChaines::adresseValide($devise, $adresse)) {
            return $net;
        }
        $dv = \App\Services\RetraitsChaines::devis($devise, $adresse, $net);
        if ($dv === null) {
            throw new \DomainException(\App\Services\RetraitsChaines::MESSAGE_RESEAU);
        }

        return $haut(($net + (float) $dv['frais']) / (1 - \App\Services\RetraitsChaines::tauxFrais($u, $devise)));
    }

    protected function etatRetraitCrypto(\App\Models\RetraitCrypto $r, ?string $reference): array
    {
        $parti = in_array($r->statut, ['envoye', 'confirme'], true);
        $lien = $r->devise === 'TRX' || $r->devise === 'USDT' ? 'https://tronscan.org/#/transaction/' : (\App\Services\RetraitsChaines::DEVISES[$r->devise]['lien'] ?? null);

        return array_filter([
            'payout_id'  => $r->jeton,
            'reference'  => $reference,
            'status'     => match ($r->statut) { 'confirme' => 'completed', 'echoue' => 'failed', 'envoye' => 'sent', default => 'pending' },
            'currency'   => $r->devise,
            'address'    => $r->adresse,
            'amount'     => (float) $r->envoye,                              // ce que l'adresse reçoit
            'debited'    => (float) $r->montant,                             // ce qui quitte votre solde crypto
            'fee'        => round((float) $r->frais + (float) $r->activation, 6),
            'txid'       => $parti ? $r->txid : null,
            'explorer'   => $parti && $r->txid && $lien ? $lien.$r->txid : null,
            'message'    => $r->statut === 'echoue' ? ($r->erreur ?: 'Retrait échoué : votre solde a été recrédité.') : null,
            'created_at' => $r->created_at?->toIso8601String(),
        ], fn ($v) => $v !== null);
    }

    /* ===================== SOLDE ===================== */

    /** Solde du marchand, par pays (pour son propre tableau de bord). */
    public function balance(Request $request)
    {
        $app = $request->attributes->get('apiApp');
        $user = $app->user;

        $held = $user->countryBalances()->pluck('balance', 'country');

        $balances = [];
        // Les pays de Tchin (Togo, Bénin, Burkina Faso) ; un ancien pays seulement s'il y reste de l'argent (3 nov. 2026).
        foreach (config('operators.countries') as $c) {
            if (! \App\Support\Pays::actif($c['code']) && (int) ($held[$c['code']] ?? 0) === 0) {
                continue;
            }
            $balances[] = [
                'country' => $c['code'],
                'name'    => $c['name'],
                'balance' => (int) ($held[$c['code']] ?? 0),
            ];
        }

        return response()->json([
            'success'  => true,
            'currency' => 'XOF',
            'total'    => (int) $user->balance,
            'balances' => $balances,
            // Ajouté le 2 oct. 2026 : le solde crypto (paiements reçus en crypto, retraits en crypto).
            'crypto'   => [
                'USDT' => (float) $user->solde_usdt, 'TRX' => (float) $user->solde_trx,
                'BNB'  => (float) $user->solde_bnb,  'SOL' => (float) $user->solde_sol,
                'GRAM' => (float) $user->solde_ton,
            ],
        ]);
    }

    /** Débite le solde du pays (une seule fois) quand un déboursement est réussi. */
    protected function finalizePayout(Transaction $tx): void
    {
        if ($tx->credited) {
            return;
        }
        // Le solde est débité du montant demandé ; les frais y sont déjà compris.
        $debit = (int) $tx->amount;
        $user = $tx->user;
        if ($user) {
            if ($tx->country) {
                CountryBalance::firstOrCreate(['user_id' => $user->id, 'country' => $tx->country], ['balance' => 0])
                    ->decrement('balance', $debit);
            }
            $user->decrement('balance', $debit);
        }
        $tx->update(['status' => 'completed', 'credited' => true]);

        // Commission de parrainage (idempotente, jamais bloquante).
        \App\Services\Referral::award($tx->fresh());
    }
}
