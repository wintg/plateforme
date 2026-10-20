<?php

namespace App\Services;

use App\Mail\PaymentReceived;
use App\Models\CountryBalance;
use App\Models\PaymentLink;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class Payments
{
    public static function methodName(?string $code): string
    {
        if (! $code) {
            return '—';
        }
        foreach (config('operators.methods') as $list) {
            foreach ($list as $m) {
                if ($m['code'] === $code) {
                    return $m['name'];
                }
            }
        }

        return $code;
    }

    /**
     * Enregistre une transaction (live) avec son statut, SANS créditer.
     * Idempotent : si le token existe déjà, renvoie la transaction existante.
     */
    public static function initiate(array $c, string $status = 'pending'): ?Transaction
    {
        $token = $c['token'] ?? null;
        if ($token) {
            $existing = Transaction::where('provider_token', $token)->first();
            if ($existing) {
                return $existing;
            }
        }
        if (empty($c['user_id'])) {
            return null;
        }

        $amount = (int) ($c['amount'] ?? 0);
        // Si l'appelant a déjà calculé les frais (devis FeeSchedule), on les respecte ;
        // sinon on calcule selon la grille (pays + volume mensuel), marchand absorbant les frais.
        if (array_key_exists('fee', $c) && array_key_exists('net', $c)) {
            $fee = (int) $c['fee'];
            $net = (int) $c['net'];
        } else {
            $q = FeeSchedule::quotePayin($amount, (string) ($c['country'] ?? ''), (int) ($c['user_id'] ?? 0), false);
            $fee = $q['fee'];
            $net = $q['net'];
        }

        return Transaction::create([
            'user_id'         => $c['user_id'],
            'payment_link_id' => $c['payment_link_id'] ?? null,
            'type'            => $c['type'] ?? 'payment', // colonne NOT NULL (défaut 'payment') — jamais null
            'country'         => $c['country'] ?? null,
            'method'          => $c['method'] ?? null,
            'method_name'     => self::methodName($c['method'] ?? null),
            'amount'          => $amount,
            'fee'             => $fee,
            'net'             => $net,
            'customer_name'   => $c['name'] ?? null,
            'customer_email'  => $c['email'] ?? null,
            'customer_phone'  => $c['phone'] ?? null,
            'status'          => $status,
            'env'             => $c['env'] ?? 'live',
            'provider_token'  => $token,
            'credited'        => false,
        ]);
    }

    /**
     * Met à jour le statut d'une transaction et crédite UNE SEULE fois si "completed".
     */
    public static function confirm(string $token, string $status, array $customer = []): void
    {
        $tx = Transaction::where('provider_token', $token)->first();
        if (! $tx) {
            return;
        }

        if (! empty($customer['name'])) {
            $tx->customer_name = $customer['name'];
        }
        if (! empty($customer['email'])) {
            $tx->customer_email = $customer['email'];
        }
        if (! empty($customer['phone'])) {
            $tx->customer_phone = $customer['phone'];
        }

        /*
         * Bac à sable : le statut suit son cours, l'abonnement d'essai avance et
         * le marchand reçoit son webhook — mais aucun argent ne bouge. Ni solde
         * crédité, ni commission de parrainage : un essai ne paie personne.
         */
        if ($tx->env !== 'live') {
            $tx->status = $status;
            $tx->save();
            \App\Services\Subscriptions::settle($tx, $status);
            self::webhook($tx);

            return;
        }

        if ($status === 'completed') {
            $tx->status = 'completed';
            $tx->save();

            /*
             * Le droit de créditer se revendique, il ne se constate pas.
             *
             * Lire `credited` puis incrémenter laisse une fenêtre : deux
             * notifications du fournisseur arrivées ensemble lisent toutes les
             * deux « pas encore crédité » et créditent deux fois. Un UPDATE
             * conditionnel ne peut être gagné que par un seul appel, et la
             * transaction SQL garantit que si le crédit échoue, la
             * revendication disparaît avec lui.
             */
            $credite = false;

            DB::transaction(function () use ($tx, &$credite) {
                $pris = Transaction::whereKey($tx->id)->where('credited', false)->update(['credited' => true]);
                if (! $pris) {
                    return;   // un autre appel s'en est déjà chargé
                }
                \App\Support\Sceau::sceller($tx->id);
                $credite = true;

                $user = $tx->user;
                if ($user) {
                    if ($tx->country) {
                        CountryBalance::firstOrCreate(
                            ['user_id' => $user->id, 'country' => $tx->country],
                            ['balance' => 0],
                        )->increment('balance', $tx->net);
                    }
                    $user->increment('balance', $tx->net);

                    // L'avis au marchand part desormais de TransactionObserver,
                    // qui couvre TOUS les types de mouvement et pas seulement
                    // l'encaissement. Le garder ici en ferait un doublon.
                }
            });

            if ($credite) {
                $tx->refresh();

                // Une recharge (dépôt) : 1 % en Tchin sur la carte cadeau, puis
                // l'e-mail « Dépôt réussi » (29 sept. 2026). Jamais bloquant.
                if (($tx->type ?? null) === 'deposit') {
                    \App\Services\Cashbacks::apresDepot($tx);
                }

                // Commission de parrainage (jamais bloquante pour le paiement)
                Referral::award($tx);

                // Si cet encaissement était une échéance d'abonnement, on fait avancer l'abonnement.
                \App\Services\Subscriptions::settle($tx, 'completed');

                self::webhook($tx);
            }

            return;
        } else {
            $tx->status = $status; // failed / cancelled / pending
            $tx->save();
            \App\Services\Subscriptions::settle($tx, $status);
            self::webhook($tx);

            return;
        }

        $tx->save();
    }

    /**
     * Notifie le webhook du marchand (callback_url du lien) — fire & forget.
     * Format type IPN : POST application/x-www-form-urlencoded, données sous la clé "data",
     * avec un "hash" (SHA-512 de la clé secrète de l'app) pour authentifier l'origine.
     */
    public static function webhook(?Transaction $tx): void
    {
        if (! $tx) {
            return;
        }
        $link = $tx->paymentLink;
        $url = $link?->callback_url;
        if (! $url) {
            return;
        }

        $secret = optional($link->apiApp)->secret_key ?? '';
        $status = $tx->status; // completed / failed / cancelled / pending
        $failed = in_array($status, ['failed', 'cancelled'], true);

        $data = [
            'response_code' => $status === 'completed' ? '00' : '1001',
            'response_text' => 'Transaction '.$status,
            // Champ hérité, conservé pour ne rien casser : constant par marchand,
            // il n'authentifie PAS le contenu. Utilisez « signature ».
            'hash'          => $secret ? hash('sha512', $secret) : '',
            'reference'     => $link?->token,
            'token'         => $tx->provider_token,
            'status'        => $status,
            'fail_reason'   => $failed ? 'Paiement '.$status : '',
            'amount'        => $tx->amount,
            'fee'           => $tx->fee,
            'net'           => $tx->net,
            'currency'      => 'XOF',
            'country'       => $tx->country,
            'method'        => $tx->method,
            'method_name'   => $tx->method_name,
            'mode'          => $tx->env === 'live' ? 'live' : 'test',
            'customer'      => [
                'name'  => $tx->customer_name,
                'email' => $tx->customer_email,
                'phone' => $tx->customer_phone,
            ],
            'custom_data'   => [],
        ];
        // Payé en crypto (2 oct. 2026) : ce qui est arrivé, dans la crypto (le solde crypto du marchand).
        if ($tx->crypto_devise) {
            $p = \App\Models\PaiementCrypto::where('transaction_id', $tx->id)->first();
            $data['crypto'] = [
                'currency' => $tx->crypto_devise,
                'amount'   => $p ? (float) $p->montant : null,      // envoyé par le client
                'credited' => (float) $tx->crypto_montant,           // arrivé sur votre solde crypto
                'txid'     => $p && $p->env === 'live' ? $p->txid : null,
            ];
        }

        self::send($url, $data, (string) $secret);
    }

    /**
     * Webhook de TEST (mode sandbox) : permet au marchand de tester son handler
     * sans aucun mouvement d'argent. Même format que le webhook réel.
     */
    /**
     * Prévenir le marchand du sort de son décaissement.
     *
     * Un versement demandé par l'API n'a pas de lien de paiement : ni adresse
     * de rappel, ni clé de signature ne se trouvent là où « webhook() » les
     * cherche. Jusqu'ici, personne n'était donc prévenu — alors que la
     * documentation promet le contraire.
     */
    public static function webhookPayout(?Transaction $tx): void
    {
        if (! $tx || $tx->type !== 'payout') {
            return;
        }

        $url = $tx->callback_url ?: optional($tx->apiApp)->webhook_url;
        if (! $url) {
            return;
        }

        $secret = optional($tx->apiApp)->secret_key ?? '';
        $status = $tx->status;

        self::send($url, [
            'response_code' => $status === 'completed' ? '00' : '1001',
            'response_text' => 'Décaissement '.$status,
            'hash'          => $secret ? hash('sha512', $secret) : '',
            'reference'     => $tx->provider_token,
            'token'         => $tx->provider_token,
            'kind'          => 'payout',
            'status'        => $status,
            'fail_reason'   => $status === 'failed' ? 'Décaissement '.$status : '',
            // Pour un décaissement, « net » est ce que le destinataire reçoit
            // et « amount » ce qui quitte le solde, frais compris.
            'amount'        => $tx->amount,
            'fee'           => $tx->fee,
            'net'           => $tx->net,
            'currency'      => 'XOF',
            'country'       => $tx->country,
            'method'        => $tx->method,
            'method_name'   => $tx->method_name,
            'mode'          => $tx->env === 'live' ? 'live' : 'test',
            'customer'      => [
                'name'  => null,
                'email' => null,
                'phone' => $tx->customer_phone,
            ],
            'custom_data'   => [],
        ] + self::blocCryptoRetrait($tx), (string) $secret);
    }

    /** « Recevoir » (19 oct. 2026) : un lien de retrait créé par l'API change d'état. */
    public static function webhookLienRetrait(\App\Models\LienRetrait $l): void
    {
        $app = $l->api_app_id ? \App\Models\ApiApp::find($l->api_app_id) : null;
        $url = $l->callback_url ?: $app?->webhook_url;
        if (! $url) {
            return;
        }
        $secret = (string) ($app?->secret_key ?? '');
        $status = \App\Services\LiensRetrait::statutApi($l->statut);
        self::send($url, [
            'response_code' => $status === 'completed' ? '00' : '1001',
            'response_text' => 'Décaissement '.$status,
            'reference'     => $l->token,
            'token'         => $l->token,
            'kind'          => 'payout_link',
            'status'        => $status,
            'fail_reason'   => (string) ($l->motif ?? ''),
            'amount'        => (float) $l->montant,
            'fee'           => (float) ($l->frais ?? 0),
            'net'           => (float) ($l->net ?? 0),
            'currency'      => $l->moyen === 'crypto' ? $l->devise : 'XOF',
            'payout_currency' => \App\Http\Controllers\Api\PayoutLinkApiController::monnaieEnvoyee($l),
            'country'       => $l->pays,
            'method'        => (($l->beneficiaire['moyen'] ?? $l->moyen) === 'momo') ? ($l->beneficiaire['methode'] ?? null) : 'crypto',
            'mode'          => $l->test() ? 'test' : 'live',
            'recipient'     => $l->beneficiaire,
            'external_ref'  => $l->external_ref,
            'custom_data'   => [],
        ], $secret);
    }

    /** Un retrait en crypto (2 oct. 2026) : la crypto envoyée, l'adresse, la transaction sur le réseau. */
    private static function blocCryptoRetrait(Transaction $tx): array
    {
        if (! $tx->crypto_devise) {
            return [];
        }
        $r = \App\Models\RetraitCrypto::where('transaction_id', $tx->id)->first();

        return ['crypto' => [
            'currency' => $tx->crypto_devise,
            'sent'     => $r ? (float) $r->envoye : null,     // ce que l'adresse reçoit
            'debited'  => $r ? (float) $r->montant : null,    // ce qui a quitté votre solde crypto
            'address'  => $r?->adresse,
            'txid'     => $r && in_array($r->statut, ['envoye', 'confirme'], true) ? $r->txid : null,
        ]];
    }

    public static function webhookTest(PaymentLink $link, string $status, array $customer = [], int $amount = 0): void
    {
        if (! $link->callback_url) {
            return;
        }
        $secret = optional($link->apiApp)->secret_key ?? '';
        $amount = $amount ?: (int) $link->amount;

        self::send($link->callback_url, [
            'response_code' => $status === 'completed' ? '00' : '1001',
            'response_text' => 'Transaction '.$status,
            // Champ hérité, conservé pour ne rien casser : constant par marchand,
            // il n'authentifie PAS le contenu. Utilisez « signature ».
            'hash'          => $secret ? hash('sha512', $secret) : '',
            'reference'     => $link->token,
            'token'         => 'test_'.$link->token,
            'status'        => $status,
            'fail_reason'   => in_array($status, ['failed', 'cancelled'], true) ? 'Paiement '.$status : '',
            'amount'        => $amount,
            'fee'           => 0,
            'net'           => $amount,
            'currency'      => 'XOF',
            'country'       => null,
            'method'        => null,
            'method_name'   => null,
            'mode'          => 'test',
            'customer'      => [
                'name'  => $customer['name'] ?? null,
                'email' => $customer['email'] ?? null,
                'phone' => $customer['phone'] ?? null,
            ],
            'custom_data'   => [],
        ], (string) $secret);
    }

    /**
     * Signature d'un webhook : HMAC-SHA256 sur les champs qui engagent de l'argent.
     * Le marchand recompose la même chaîne à partir de ce qu'il reçoit et compare.
     * L'horodatage borne la fenêtre de rejeu.
     */
    public static function signaturePayload(array $d, int $ts): string
    {
        return implode('.', [
            $ts,
            (string) ($d['reference'] ?? ''),
            (string) ($d['token'] ?? ''),
            (string) ($d['status'] ?? ''),
            (string) ($d['amount'] ?? ''),
            (string) ($d['net'] ?? ''),
            (string) ($d['mode'] ?? ''),
        ]);
    }

    public static function sign(array $d, int $ts, string $secret): string
    {
        return hash_hmac('sha256', self::signaturePayload($d, $ts), $secret);
    }
    /** Envoi signé vers un serveur marchand (abonnements, événements divers). */
    public static function notify(string $url, array $data, string $secret = ''): void
    {
        self::send($url, $data, $secret);
    }

    /** POST application/x-www-form-urlencoded {data: ...} — fire & forget. */
    private static function send(string $url, array $data, string $secret = ''): void
    {
        if (! self::publicHttpsUrl($url)) {
            Log::warning('Webhook bloqué (URL non publique/HTTP interne): '.$url);

            return;
        }

        $ts = time();
        $sig = $secret ? self::sign($data, $ts, $secret) : '';
        $data['timestamp'] = $ts;
        $data['signature'] = $sig;

        $entetes = array_filter([
            'Tchin-Timestamp' => (string) $ts,
            'Tchin-Signature' => $sig ? 'v1='.$sig : null,
        ]);

        /*
         * En file d'attente, avec réessais.
         *
         * Deux raisons : le client qui paie n'a pas à attendre le serveur du
         * marchand, et une panne d'une seconde chez lui ne doit pas lui coûter
         * la notification. Si la file est indisponible, on tente quand même
         * l'envoi direct — mieux vaut un essai que rien.
         */
        try {
            \App\Jobs\NotifierMarchand::dispatch($url, $data, $entetes);
        } catch (\Throwable $e) {
            Log::warning('Webhook marchand non mis en file : '.$e->getMessage());

            try {
                \Illuminate\Support\Facades\Http::timeout(15)->withHeaders($entetes)
                    ->asForm()->post($url, ['data' => $data]);
            } catch (\Throwable $e2) {
                Log::warning('Webhook marchand: '.$e2->getMessage());
            }
        }
    }

    /** Anti-SSRF : refuse les URL non http(s) et celles pointant vers des IP privées/réservées. */
    private static function publicHttpsUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! $parts || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
            return false;
        }
        $host = $parts['host'];
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return false; // résolution impossible
        }

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /** Enregistre un retrait (déboursement) confirmé et débite le solde du pays. Idempotent. */
    public static function recordPayout(array $c): ?Transaction
    {
        $token = $c['token'] ?? null;
        if ($token) {
            $existing = Transaction::where('provider_token', $token)->first();
            if ($existing) {
                return $existing;
            }
        }
        $amount = (int) ($c['amount'] ?? 0);

        $tx = Transaction::create([
            'user_id'        => $c['user_id'],
            'type'           => 'payout',
            'country'        => $c['country'] ?? null,
            'method'         => $c['method'] ?? null,
            'method_name'    => self::methodName($c['method'] ?? null),
            'amount'         => $amount,
            'fee'            => 0,
            'net'            => $amount,
            'customer_phone' => $c['phone'] ?? null,
            'status'         => $c['status'] ?? 'completed',
            'env'            => 'live',
            'provider_token' => $token,
            'credited'       => true,
        ]);

        $user = User::find($c['user_id']);
        if ($user) {
            if (! empty($c['country'])) {
                $cb = CountryBalance::firstOrCreate(['user_id' => $user->id, 'country' => $c['country']], ['balance' => 0]);
                $cb->decrement('balance', $amount);
            }
            $user->decrement('balance', $amount);
        }

        return $tx;
    }
}
