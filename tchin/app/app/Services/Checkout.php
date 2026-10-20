<?php

namespace App\Services;

use App\Models\PaymentLink;

/**
 * Cœur de l'encaissement, PARTAGÉ entre la page hébergée (PaymentLinkController::pay)
 * et l'API directe (PublicApiController::chargePayment) : crée la facture PayDunya puis
 * déclenche la charge opérateur, et renvoie un résultat NORMALISÉ (aucune redirection ni
 * réponse HTTP — chaque appelant décide de sa présentation : redirect web / JSON API).
 */
class Checkout
{
    public function __construct(protected Paydunya $paydunya) {}

    /**
     * @param  array  $in  country, method, phone, otp?, password?, name?, email?,
     *                     amount?(si lien à montant libre), return_url?, cancel_url?
     * @return array{ok:bool,status:string,action:?string,redirect_url:?string,message:?string,charged:?int,invoice_token:?string}
     *         status  = pending | completed | failed
     *         action  = confirm_on_phone | redirect | otp_required | done | null
     */
    public function charge(PaymentLink $link, array $in): array
    {
        $amount = $link->is_fixed ? (int) $link->amount : (int) ($in['amount'] ?? 0);
        $store  = $link->user->business_name ?: config('tchin.name', 'Tchin');

        // Le numéro au format national, comme les opérateurs l'exigent : sans espaces,
        // sans « + » ni indicatif (« +228 90… », « 22890… » → « 90… » ; Bénin à
        // 8 chiffres → « 01… »). Avant le 27 sept. 2026, il partait tel que tapé, et
        // l'opérateur le refusait (« numéro invalide », « entre 1 et 8 chiffres »).
        // Pas en bac à sable : le compte de test PayDunya garde son propre format.
        if (! $link->isSandbox() && ! empty($in['country'])) {
            $in['phone'] = \App\Support\NumerosMobile::national((string) $in['country'], (string) ($in['phone'] ?? ''));
        }

        // Identité client : nom/email non obligatoires côté client, mais l'opérateur exige des
        // valeurs non vides → email technique dérivé du numéro (jamais affiché) + nom générique.
        $phoneDigits = preg_replace('/\D/', '', (string) ($in['phone'] ?? '')) ?: 'client';
        $name  = (isset($in['name']) && trim((string) $in['name']) !== '') ? $in['name'] : 'Client';
        $email = (isset($in['email']) && trim((string) $in['email']) !== '') ? $in['email'] : $phoneDigits.'@pay.tchin.tech';

        // Opérateur à OTP en LIVE sans code fourni → on ne crée pas de facture, on réclame l'OTP.
        if (! $link->isSandbox() && $this->flowOf($in['method']) === 'otp' && trim((string) ($in['otp'] ?? '')) === '') {
            return $this->fail("Cet opérateur exige un code de paiement (OTP). Faites composer le code USSD au client, puis renvoyez la requête avec « otp ».", 'otp_required');
        }

        // Devis : "frais à la charge du client" majore le montant facturé ; sinon le marchand absorbe.
        $quote   = FeeSchedule::quotePayin($amount, $in['country'], $link->user_id, (bool) $link->fees_on_customer);
        $charged = $quote['charged'];
        // Remise d'une relance (18 oct. 2026) : le client paie moins, Tchin prend moins de frais,
        // le marchand reçoit exactement la même chose (net inchangé). Vérifiée par Relances::remisePour.
        $remise = max(0, (int) ($in['remise'] ?? 0));
        if ($remise > 0 && $remise < $quote['fee']) {
            $charged -= $remise;
            $quote['fee'] -= $remise;
        }

        // 1) Facture
        $inv = $this->paydunya->createInvoice(
            $charged,
            $link->title,
            $store,
            [
                'return_url'   => $in['return_url'] ?? url('/pay/'.$link->token.'?status=success'),
                'cancel_url'   => $in['cancel_url'] ?? url('/pay/'.$link->token.'?status=cancel'),
                'callback_url' => url('/api/paydunya/ipn'),
            ],
            ['link_token' => $link->token, 'user_id' => $link->user_id, 'country' => $in['country'], 'method' => $in['method']],
            $link->env,
        );

        if (! ($inv['ok'] ?? false) || empty($inv['token'])) {
            return $this->fail($inv['error'] ?? 'Paiement indisponible.');
        }

        // 2) Charge (sandbox = mot de passe compte test / live = flux opérateur)
        $res = $this->paydunya->charge($link->env, $in['method'], [
            'name'     => $name,
            'email'    => $email,
            'phone'    => $in['phone'],
            'otp'      => $in['otp'] ?? '',
            'password' => $in['password'] ?? '',
            'token'    => $inv['token'],
            'country'  => $in['country'],
        ]);

        // Le fournisseur n'a pas répondu : la demande a pu partir quand même.
        $sansReponse = (bool) ($res['sans_reponse'] ?? false);

        // La santé des réseaux ne se juge qu'en réel : un essai n'a pas à faire
        // déclarer un opérateur hors service.
        if (! $link->isSandbox()) {
            OperatorStatus::record($in['method'], $res['ok'] ?? false, $res['message'] ?? ($res['error'] ?? null));
        }

        /*
         * La transaction est enregistrée dans les DEUX modes, avec son statut
         * (en attente si l'opérateur accepte, échouée sinon).
         *
         * Un paiement de test qui ne laisse aucune trace ne peut plus être
         * suivi : le marchand interroge son statut et lit « en attente » pour
         * toujours. C'est au moment de créditer, et là seulement, que le bac à
         * sable se distingue du réel — voir Payments::confirm.
         */
        Payments::initiate([
            'user_id'         => $link->user_id,
            'payment_link_id' => $link->id,
            'country'         => $in['country'],
            'method'          => $in['method'],
            'amount'          => $charged,
            'fee'             => $quote['fee'],
            'net'             => $quote['net'],
            'name'            => $name,
            'email'           => $email,
            'phone'           => $in['phone'],
            'token'           => $inv['token'],
            'env'             => $link->env,
        ], (($res['ok'] ?? false) || $sansReponse) ? 'pending' : 'failed');

        if (! empty($res['url'])) {
            return $this->pending('redirect', $charged, $inv['token'], null, $res['url']); // Wave / OM QR / Djamo
        }

        if ($res['ok'] ?? false) {
            // En bac à sable, l'opérateur a déjà tranché : on clôt tout de suite,
            // ce qui prévient le marchand par le même webhook qu'en réel.
            if ($link->isSandbox()) {
                Payments::confirm($inv['token'], 'completed', ['name' => $name, 'email' => $email, 'phone' => $in['phone']]);

                return ['ok' => true, 'status' => 'completed', 'action' => 'done', 'redirect_url' => null,
                        'message' => 'Paiement de test confirmé.', 'charged' => $charged, 'invoice_token' => $inv['token']];
            }

            // Confirmation + crédit via le webhook IPN.
            return $this->pending('confirm_on_phone', $charged, $inv['token'], $res['message'] ?? 'Paiement en cours, confirmez sur votre téléphone.');
        }

        /*
         * Sans réponse, on n'annonce pas l'échec.
         *
         * Le paiement reste en attente : si la demande est arrivée sur le
         * téléphone du client et qu'il la confirme, le rattrapage
         * (payins:reconcile) le verra dans les minutes qui suivent. Annoncer
         * « refusé » ferait fuir un client dont le paiement va aboutir.
         */
        if ($sansReponse) {
            return $this->pending('confirm_on_phone', $charged, $inv['token'],
                'Nous n’avons pas eu de réponse du réseau. Si la demande arrive sur votre téléphone, vous pouvez la confirmer : le paiement se mettra à jour tout seul.');
        }

        return $this->fail($res['message'] ?? $res['error'] ?? 'Paiement refusé.');
    }

    /** Type de flux d'un moyen (otp | push | redirect) d'après la config. */
    protected function flowOf(string $code): ?string
    {
        foreach (config('operators.methods') as $list) {
            foreach ($list as $m) {
                if (($m['code'] ?? null) === $code) {
                    return $m['flow'] ?? null;
                }
            }
        }

        return null;
    }

    protected function pending(string $action, int $charged, string $invoiceToken, ?string $message = null, ?string $url = null): array
    {
        return ['ok' => true, 'status' => 'pending', 'action' => $action, 'redirect_url' => $url,
                'message' => $message, 'charged' => $charged, 'invoice_token' => $invoiceToken];
    }

    protected function fail(string $message, ?string $action = null): array
    {
        return ['ok' => false, 'status' => 'failed', 'action' => $action, 'redirect_url' => null,
                'message' => $message, 'charged' => null, 'invoice_token' => null];
    }
}
