<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Paydunya
{
    protected function modeFor(string $env): string
    {
        return $env === 'sandbox' ? 'test' : 'live';
    }

    public function base(string $env): string
    {
        return $this->modeFor($env) === 'test'
            ? 'https://app.paydunya.com/sandbox-api/v1'
            : 'https://app.paydunya.com/api/v1';
    }

    protected function keys(string $env): array
    {
        $mode = $this->modeFor($env);

        return [
            'master'  => (string) Setting::getSecret('paydunya_master'),
            'private' => (string) Setting::getSecret("paydunya_{$mode}_private"),
            'token'   => (string) Setting::getSecret("paydunya_{$mode}_token"),
        ];
    }

    public function configured(string $env): bool
    {
        $k = $this->keys($env);

        return $k['master'] !== '' && $k['private'] !== '' && $k['token'] !== '';
    }

    protected function headers(string $env): array
    {
        $k = $this->keys($env);

        return [
            'Content-Type'         => 'application/json',
            'PAYDUNYA-MASTER-KEY'  => $k['master'],
            'PAYDUNYA-PRIVATE-KEY' => $k['private'],
            'PAYDUNYA-TOKEN'       => $k['token'],
        ];
    }

    protected function call(string $env, string $path, array $body): array
    {
        if (! $this->configured($env)) {
            $label = $env === 'sandbox' ? 'sandbox (test)' : 'live';

            return ['ok' => false, 'error' => 'Service de paiement momentanément indisponible.'];
        }

        try {
            $res = Http::withHeaders($this->headers($env))->timeout(40)
                ->post($this->base($env).'/'.$path, $body);
        } catch (\Throwable $e) {
            Log::warning('PayDunya '.$path.' : '.$e->getMessage());

            /*
             * « Pas de réponse » n'est pas « refusé ».
             *
             * La demande a pu arriver jusqu'à l'opérateur et sonner sur le
             * téléphone du client. L'appelant doit pouvoir faire la différence :
             * un refus se clôt, une absence de réponse s'attend.
             */
            return ['ok' => false, 'sans_reponse' => true, 'error' => 'Connexion au service de paiement impossible.'];
        }

        return $res->json() ?? [];
    }

    /** Crée la facture et renvoie le token. */
    public function createInvoice(int $amount, string $description, string $storeName, array $actions, array $custom, string $env): array
    {
        $d = $this->call($env, 'checkout-invoice/create', [
            'invoice'     => ['total_amount' => $amount, 'description' => $description],
            'store'       => ['name' => $storeName],
            'actions'     => $actions,
            'custom_data' => $custom,
        ]);

        if (isset($d['error'])) {
            return ['ok' => false, 'error' => $d['error']];
        }
        if (($d['response_code'] ?? null) === '00') {
            return ['ok' => true, 'token' => $d['token'] ?? null, 'url' => $d['response_text'] ?? null];
        }

        return ['ok' => false, 'error' => $d['response_text'] ?? 'Erreur lors de la création du paiement.'];
    }

    /**
     * Déclenche le paiement.
     *  - SANDBOX : endpoint unique softpay/checkout/make-payment (email + téléphone + mot de passe du compte test)
     *  - LIVE    : endpoint propre à chaque opérateur (champs exacts selon la doc)
     * $ctx : name, email, phone, otp, password, token, country
     */
    public function charge(string $env, string $code, array $ctx): array
    {
        if ($env === 'sandbox') {
            $d = $this->call($env, 'checkout/make-payment', [
                'phone_phone'    => $ctx['phone'],
                'customer_email' => $ctx['email'],
                'password'       => $ctx['password'] ?? '',
                'invoice_token'  => $ctx['token'],
            ]);

            return $this->normalize($d);
        }

        [$slug, $body] = $this->operatorRequest($code, $ctx);
        if ($slug === '') {
            return ['ok' => false, 'error' => 'Opérateur non pris en charge.'];
        }

        $res = $this->normalize($this->call($env, 'softpay/'.$slug, $body));
        if (! ($res['ok'] ?? false)) {
            // Journalise le motif exact renvoyé par le service de paiement (diagnostic des échecs).
            Log::warning('SoftPay refusé', [
                'operator' => $code,
                'env'      => $env,
                'reason'   => $res['message'] ?? $res['error'] ?? null,
                'raw'      => $res['raw'] ?? null,
            ]);
        }

        return $res;
    }

    protected function normalize(array $d): array
    {
        if (isset($d['error']) && ! isset($d['success'])) {
            return ['ok' => false, 'error' => $d['error'], 'sans_reponse' => (bool) ($d['sans_reponse'] ?? false)];
        }

        return [
            'ok'      => ($d['success'] ?? false) === true || ($d['response_code'] ?? null) === '00',
            'url'     => $d['url'] ?? ($d['other_url']['om_url'] ?? null),
            'message' => $d['message'] ?? ($d['response_text'] ?? null),
            // Orange Money Sénégal : ouvrir directement l'application (Orange Money ou
            // Max it) — la page `url` n'est qu'un QR code, inutile sur le téléphone.
            'liens'   => array_filter([
                'orange_money' => $d['other_url']['om_url'] ?? $d['om_url'] ?? null,
                'maxit'        => $d['other_url']['maxit_url'] ?? $d['maxit_url'] ?? null,
            ]),
            // Wizall : l'identifiant à renvoyer avec le code reçu par SMS (wizallConfirm).
            'transaction_id' => $d['TransactionID'] ?? $d['transaction_id'] ?? ($d['data']['TransactionID'] ?? null),
            'raw'     => $d,
        ];
    }

    /**
     * Wizall Sénégal, 2e étape : le client a reçu un code par SMS ; on le
     * renvoie avec l'identifiant de la 1re réponse (doc SoftPay de PayDunya).
     */
    public function wizallConfirm(string $code, string $phone, string $transactionId): array
    {
        return $this->normalize($this->call('live', 'softpay/wizall-money-senegal/confirm', [
            'authorization_code' => $code,
            'phone_number'       => $phone,
            'transaction_id'     => $transactionId,
        ]));
    }

    /** Mappe un moyen vers [endpoint, corps] avec les noms de champs exacts de PayDunya. */
    protected function operatorRequest(string $code, array $c): array
    {
        $name = $c['name']; $email = $c['email']; $phone = $c['phone']; $otp = $c['otp'] ?? ''; $token = $c['token'];

        return match ($code) {
            'orange-money-senegal' => ['new-orange-money-senegal', ['customer_name' => $name, 'customer_email' => $email, 'phone_number' => $phone, 'invoice_token' => $token]],
            'free-money-senegal'   => ['free-money-senegal', ['customer_name' => $name, 'customer_email' => $email, 'phone_number' => $phone, 'payment_token' => $token]],
            'expresso-senegal'     => ['expresso-senegal', ['expresso_sn_fullName' => $name, 'expresso_sn_email' => $email, 'expresso_sn_phone' => $phone, 'payment_token' => $token]],
            'wave-senegal'         => ['wave-senegal', ['wave_senegal_fullName' => $name, 'wave_senegal_email' => $email, 'wave_senegal_phone' => $phone, 'wave_senegal_payment_token' => $token]],
            'wizall-senegal'       => ['wizall-money-senegal', ['customer_name' => $name, 'customer_email' => $email, 'phone_number' => $phone, 'invoice_token' => $token]],
            'orange-money-ci'      => ['orange-money-ci', ['orange_money_ci_customer_fullname' => $name, 'orange_money_ci_email' => $email, 'orange_money_ci_phone_number' => $phone, 'orange_money_ci_otp' => $otp, 'payment_token' => $token]],
            'mtn-ci'               => ['mtn-ci', ['mtn_ci_customer_fullname' => $name, 'mtn_ci_email' => $email, 'mtn_ci_phone_number' => $phone, 'mtn_ci_wallet_provider' => 'MTNCI', 'payment_token' => $token]],
            'moov-ci'              => ['moov-ci', ['moov_ci_customer_fullname' => $name, 'moov_ci_email' => $email, 'moov_ci_phone_number' => $phone, 'payment_token' => $token]],
            'wave-ci'              => ['wave-ci', ['wave_ci_fullName' => $name, 'wave_ci_email' => $email, 'wave_ci_phone' => $phone, 'wave_ci_payment_token' => $token]],
            'orange-money-burkina' => ['orange-money-burkina', ['name_bf' => $name, 'email_bf' => $email, 'phone_bf' => $phone, 'otp_code' => $otp, 'payment_token' => $token]],
            'moov-burkina'         => ['moov-burkina', ['moov_burkina_faso_fullName' => $name, 'moov_burkina_faso_email' => $email, 'moov_burkina_faso_phone_number' => $phone, 'moov_burkina_faso_payment_token' => $token]],
            'moov-benin'           => ['moov-benin', ['moov_benin_customer_fullname' => $name, 'moov_benin_email' => $email, 'moov_benin_phone_number' => $phone, 'payment_token' => $token]],
            'mtn-benin'            => ['mtn-benin', ['mtn_benin_customer_fullname' => $name, 'mtn_benin_email' => $email, 'mtn_benin_phone_number' => $phone, 'mtn_benin_wallet_provider' => 'MTNBENIN', 'payment_token' => $token]],
            'celtiis-benin'        => ['celtiis-cash', ['celtiis_cash_customer_fullname' => $name, 'celtiis_cash_customer_email' => $email, 'celtiis_cash_phone_number' => $phone, 'payment_token' => $token]],
            't-money-togo'         => ['t-money-togo', ['name_t_money' => $name, 'email_t_money' => $email, 'phone_t_money' => $phone, 'payment_token' => $token]],
            'moov-togo'            => ['moov-togo', ['moov_togo_customer_fullname' => $name, 'moov_togo_email' => $email, 'moov_togo_customer_address' => 'NA', 'moov_togo_phone_number' => $phone, 'payment_token' => $token]],
            'orange-money-mali'    => ['orange-money-mali', ['orange_money_mali_customer_fullname' => $name, 'orange_money_mali_email' => $email, 'orange_money_mali_phone_number' => $phone, 'orange_money_mali_customer_address' => 'NA', 'payment_token' => $token]],
            'moov-mali'            => ['moov-mali', ['moov_ml_customer_fullname' => $name, 'moov_ml_email' => $email, 'moov_ml_phone_number' => $phone, 'moov_ml_customer_address' => 'NA', 'payment_token' => $token]],
            'mtn-cameroun'         => ['mtn-cameroun', ['mtn_cameroun_customer_fullname' => $name, 'mtn_cameroun_email' => $email, 'mtn_cameroun_phone_number' => $phone, 'mtn_cameroun_wallet_provider' => 'MTNCAMEROUN', 'payment_token' => $token]],
            'djamo-senegal'        => ['djamo', ['djamo_fullName' => $name, 'djamo_email' => $email, 'djamo_phone' => $phone, 'code_country' => 'sn', 'djamo_payment_token' => $token]],
            'djamo-ci'             => ['djamo', ['djamo_fullName' => $name, 'djamo_email' => $email, 'djamo_phone' => $phone, 'code_country' => 'ci', 'djamo_payment_token' => $token]],
            default                => ['', []],
        };
    }

    /**
     * Lit chez PayDunya l'état réel d'une facture.
     *
     * C'est le filet de sécurité de l'IPN : si la notification se perd, ce
     * relevé dit ce qui s'est vraiment passé. L'appel est en GET, et PayDunya
     * répond parfois 200 avec un corps vide — on réessaie alors, brièvement.
     *
     * Renvoie ['ok' => bool, 'status' => completed|pending|cancelled|failed,
     *          'customer' => [...], 'fail_reason' => ?string, 'raw' => [...]].
     */
    public function invoiceStatus(string $env, string $token): array
    {
        if (! $this->configured($env)) {
            return ['ok' => false, 'error' => 'Service de paiement non configuré.'];
        }

        $url = $this->base($env).'/checkout-invoice/confirm/'.$token;
        $d   = [];

        for ($essai = 1; $essai <= 4; $essai++) {
            try {
                $r = Http::withHeaders($this->headers($env))->timeout(30)->get($url);
            } catch (\Throwable $e) {
                if ($essai === 4) {
                    Log::warning('PayDunya invoiceStatus : '.$e->getMessage(), ['token' => $token]);

                    return ['ok' => false, 'error' => 'Connexion au service de paiement impossible.'];
                }
                usleep(400000);
                continue;
            }

            $d = $r->json() ?? [];
            if ($d !== []) {
                break;
            }
            usleep(400000);   // corps vide : PayDunya répond parfois 200 sans contenu
        }

        if ($d === []) {
            return ['ok' => false, 'error' => 'Réponse vide du service de paiement.'];
        }
        if (($d['response_code'] ?? null) !== '00') {
            return ['ok' => false, 'error' => $d['response_text'] ?? 'Facture introuvable.', 'raw' => $d];
        }

        return [
            'ok'          => true,
            'status'      => strtolower((string) ($d['status'] ?? 'pending')),
            'customer'    => [
                'name'  => $d['customer']['name']  ?? null,
                'email' => $d['customer']['email'] ?? null,
                'phone' => $d['customer']['phone'] ?? null,
            ],
            'amount'      => (int) ($d['invoice']['total_amount'] ?? 0),
            'custom_data' => $d['custom_data'] ?? [],
            'fail_reason' => $d['fail_reason'] ?? null,
            'raw'         => $d,
        ];
    }

    /* ===================== DÉBOURSEMENT (live uniquement) ===================== */

    /** Déduit le pays Tchin à débiter à partir du withdraw_mode. */
    public static function withdrawCountry(string $mode): ?string
    {
        $map = [
            'burkina-faso' => 'BF', 'senegal' => 'SN', 'cameroun' => 'CM', 'burkina' => 'BF',
            'benin' => 'BJ', 'togo' => 'TG', 'mali' => 'ML', 'ci' => 'CI', 'sn' => 'SN',
            'bj' => 'BJ', 'tg' => 'TG', 'ml' => 'ML', 'bf' => 'BF', 'cm' => 'CM',
        ];
        foreach ($map as $needle => $code) {
            if (str_ends_with($mode, '-'.$needle)) {
                return $code;
            }
        }

        return null;
    }

    protected function callRaw(string $env, string $url, array $body): array
    {
        if (! $this->configured($env)) {
            return ['error' => 'Service de paiement non configuré.'];
        }
        try {
            $r = Http::withHeaders($this->headers($env))->timeout(45)->post($url, $body);
        } catch (\Throwable $e) {
            Log::warning('PayDunya disburse: '.$e->getMessage());

            // Délai dépassé, connexion coupée : PayDunya a pu traiter la demande
            // quand même. Ce n'est PAS un refus (voir payout() et l'API).
            return ['error' => 'Connexion au service de paiement impossible.', 'sans_reponse' => true];
        }

        $j = $r->json();
        if (! is_array($j) || $j === []) {
            Log::warning('PayDunya disburse: réponse vide ou illisible (HTTP '.$r->status().') pour '.$url);

            return ['error' => 'Réponse vide du service de paiement.', 'sans_reponse' => true, 'http' => $r->status()];
        }

        return $j;
    }

    public function disburseInitiate(array $payload): array
    {
        return $this->callRaw('live', 'https://app.paydunya.com/api/v2/disburse/get-invoice', $payload);
    }

    /**
     * Même appel, mais on garde le code HTTP.
     *
     * Quand le fournisseur renvoie sa propre page d'erreur, il n'y a pas de
     * JSON à lire — et c'est pourtant une réponse pleine de sens : son
     * traitement a planté sur ce mode de retrait. Sans le code HTTP, ce refus
     * passait pour un succès.
     *
     * @return array{http:?int, json:?array}
     */
    public function disbursePeek(array $payload): array
    {
        if (! $this->configured('live')) {
            return ['http' => null, 'json' => null];
        }

        try {
            $r = Http::withHeaders($this->headers('live'))->timeout(30)
                ->post('https://app.paydunya.com/api/v2/disburse/get-invoice', $payload);
        } catch (\Throwable $e) {
            return ['http' => null, 'json' => null];
        }

        $j = $r->json();

        return ['http' => $r->status(), 'json' => is_array($j) ? $j : null];
    }

    public function disburseSubmit(string $token, ?string $disburseId = null): array
    {
        $body = ['disburse_invoice' => $token];
        if ($disburseId) {
            $body['disburse_id'] = $disburseId;
        }

        return $this->callRaw('live', 'https://app.paydunya.com/api/v2/disburse/submit-invoice', $body);
    }

    public function disburseStatus(string $token): array
    {
        return $this->callRaw('live', 'https://app.paydunya.com/api/v2/disburse/check-status', ['disburse_invoice' => $token]);
    }

    /** Soldes PayDunya de la plateforme par pays (GET check-balance). */
    public function balance(): array
    {
        if (! $this->configured('live')) {
            return ['ok' => false, 'error' => 'Clés PayDunya live manquantes (/wintg/parametres).', 'balances' => []];
        }
        try {
            $r = Http::withHeaders($this->headers('live'))->timeout(30)
                ->get('https://app.paydunya.com/api/v2/disburse/check-balance');
            $d = $r->json() ?? [];
        } catch (\Throwable $e) {
            Log::warning('PayDunya balance: '.$e->getMessage());

            return ['ok' => false, 'error' => 'Connexion au service de paiement impossible.', 'balances' => []];
        }

        // La réponse contient des clés type "Balance SN", "Balance CI"… (XOF).
        $balances = [];
        foreach ($d as $k => $v) {
            if (stripos((string) $k, 'balance') !== false || stripos((string) $k, 'solde') !== false) {
                $balances[trim(str_ireplace(['balance', 'solde'], '', $k))] = $v;
            }
        }
        $ok = ($d['response_code'] ?? null) === '00' || ! empty($balances);

        return [
            'ok'       => $ok,
            'balances' => $balances,
            'raw'      => $d,
            'error'    => $ok ? null : ($d['response_text'] ?? 'Solde indisponible.'),
        ];
    }

    /** Décaissement (retrait) vers un numéro mobile money. Initiation + soumission. */
    /**
     * Le nom du réseau côté versement.
     *
     * PayDunya n'emploie pas partout le même identifiant pour encaisser et pour
     * verser : « moov-burkina » encaisse, mais c'est « moov-burkina-faso » qui
     * verse. La correspondance vit dans la configuration, à côté de l'opérateur
     * qu'elle concerne.
     */
    public static function modeDeRetrait(string $code): string
    {
        foreach (config('operators.methods', []) as $liste) {
            foreach ($liste as $m) {
                if (($m['code'] ?? null) === $code) {
                    return (string) ($m['payout_mode'] ?? $code);
                }
            }
        }

        return $code;
    }

    public function payout(string $withdrawMode, string $phone, int $amount, string $callback): array
    {
        $init = $this->disburseInitiate([
            'account_alias' => $phone,
            'amount'        => $amount,
            'withdraw_mode' => self::modeDeRetrait($withdrawMode),
            'callback_url'  => $callback,
        ]);

        if (($init['response_code'] ?? null) !== '00' || empty($init['disburse_token'])) {
            return ['ok' => false, 'error' => $init['response_text'] ?? $init['error'] ?? 'Échec de l’initiation du retrait.', 'raw' => $init];
        }

        $sub = $this->disburseSubmit($init['disburse_token']);

        /*
         * PayDunya n'a pas répondu à la soumission (délai de 45 s dépassé) : le
         * versement a pu partir quand même. Le 25 sept. 2026, deux retraits ainsi
         * crus « échoués » ont bien été envoyés. On le garde donc « en attente » :
         * payouts:reconcile lit son vrai statut toutes les 2 minutes, débite s'il
         * est parti, rembourse s'il a échoué.
         */
        if (! empty($sub['sans_reponse'])) {
            return ['ok' => true, 'status' => 'pending', 'token' => $init['disburse_token'], 'message' => null, 'raw' => $sub, 'sans_reponse' => true];
        }

        $rc = $sub['response_code'] ?? null;
        $status = $sub['status'] ?? ($rc === '00' ? 'success' : 'failed');

        return [
            'ok'      => $rc === '00' && in_array($status, ['success', 'pending'], true),
            'status'  => $status,
            'token'   => $init['disburse_token'],
            'message' => $sub['response_text'] ?? $sub['description'] ?? null,
            'raw'     => $sub,
        ];
    }

    /**
     * Transfert compte-à-compte entre deux comptes PayDunya de la plateforme
     * (rééquilibrage réel des soldes pays). Fait l'initiation puis la soumission.
     */
    public function accountTransfer(string $debitAccount, string $creditAccount, int $amount, string $callback): array
    {
        // Le franc CFA d'Afrique centrale (XAF, Cameroun) et celui d'Afrique de
        // l'Ouest (XOF) ne passent pas de l'un à l'autre : PayDunya refuse (« Invalid
        // account alias or account not found »). Chaque parcours le vérifie déjà ;
        // ici, le dernier rempart, pour tout transfert de compte à compte.
        $pays = array_flip((array) config('tchin.paydunya_accounts', []));
        $xaf = (array) config('tchin.xaf_countries', ['CM']);
        if (isset($pays[$debitAccount], $pays[$creditAccount])
            && in_array($pays[$debitAccount], $xaf, true) !== in_array($pays[$creditAccount], $xaf, true)) {
            return ['ok' => false, 'error' => 'Transfert impossible entre le franc CFA CEMAC (Cameroun) et le franc CFA UEMOA.'];
        }

        $init = $this->disburseInitiate([
            'account_alias'        => $creditAccount,
            'amount'               => $amount,
            'withdraw_mode'        => 'paydunya',
            'debit_account_number' => $debitAccount,
            'callback_url'         => $callback,
        ]);

        if (($init['response_code'] ?? null) !== '00' || empty($init['disburse_token'])) {
            return ['ok' => false, 'error' => $init['response_text'] ?? $init['error'] ?? 'Échec de l’initiation du transfert.', 'raw' => $init];
        }

        $sub = $this->disburseSubmit($init['disburse_token']);
        $rc = $sub['response_code'] ?? null;
        $status = $sub['status'] ?? ($rc === '00' ? 'success' : 'failed');

        return [
            'ok'      => $rc === '00' && in_array($status, ['success', 'pending'], true),
            'status'  => $status,
            'token'   => $init['disburse_token'],
            'message' => $sub['response_text'] ?? $sub['description'] ?? null,
            'raw'     => $sub,
        ];
    }
}
