<?php

namespace App\Http\Controllers;

use App\Models\PaymentLink;
use App\Models\Setting;
use App\Services\Paydunya;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaydunyaWebhookController extends Controller
{
    /**
     * IPN PayDunya — notification de transaction (POST).
     * Vérifie le hash (SHA-512 de la Master Key), puis enregistre le paiement
     * (commission 5% + crédit du solde pays + email marchand) de façon idempotente.
     */
    public function ipn(Request $request)
    {
        $data = $request->input('data', []);

        // Rappel d'un versement (déboursement) : ses champs sont à plat (token,
        // withdraw_mode, status…). Le hash d'abord ; puis on ne croit pas le rappel,
        // on relit le statut chez PayDunya (App\Services\RetraitsArgent).
        if ((! is_array($data) || empty($data)) && $request->filled('withdraw_mode') && $request->filled('token')) {
            $master = (string) Setting::getSecret('paydunya_master');
            if ($master === '' || ! hash_equals(hash('sha512', $master), (string) $request->input('hash'))) {
                return response()->json(['received' => false], 403);
            }
            \App\Services\RetraitsArgent::surRappel((string) $request->input('token'));

            return response()->json(['received' => true]);
        }

        if (! is_array($data) || empty($data)) {
            return response()->json(['received' => false]);
        }

        // Vérification du hash (sécurité) — OBLIGATOIRE : un hash absent ou invalide est rejeté.
        $master = (string) Setting::getSecret('paydunya_master');
        $hash = (string) ($data['hash'] ?? '');
        if ($master === '' || ! hash_equals(hash('sha512', $master), $hash)) {
            Log::warning('IPN PayDunya : hash absent ou invalide — rejeté.');

            return response()->json(['received' => false], 403);
        }

        $status  = $data['status'] ?? null;
        $invoice = $data['invoice'] ?? [];
        $custom  = $data['custom_data'] ?? [];
        $customer = $data['customer'] ?? [];
        $token   = $invoice['token'] ?? null;
        $mode    = $data['mode'] ?? 'live';

        // « test » ne se croit pas sur parole : seul l'essai d'une transaction de
        // bac à sable qui existe chez nous (env « sandbox ») passe sans
        // vérification. Sinon un IPN « test » portant la référence d'un vrai
        // paiement le créditerait.
        if ($mode === 'test') {
            $envTx = $token ? \App\Models\Transaction::where('provider_token', $token)->value('env') : null;
            if (! $envTx || $envTx === 'live') {
                $mode = 'live';
            }
        }

        /*
         * Double vérification (26 sept. 2026). Le hash de PayDunya est le MÊME pour
         * tous les IPN (SHA-512 de la clé maître) : il prouve que l'envoyeur connaît
         * ce secret, pas que CE paiement a eu lieu. Avant d'appliquer quoi que ce
         * soit en réel, on relit la facture chez PayDunya avec notre clé privée :
         * c'est sa réponse qui fait foi (statut, montant, données). Un IPN forgé,
         * rejoué ou modifié ne crédite rien. Encore en cours ou illisible : on
         * n'applique rien, payins:reconcile (toutes les 5 min) tranchera.
         */
        if ($token && $mode !== 'test') {
            $verif = app(Paydunya::class)->invoiceStatus('live', (string) $token);
            if (! ($verif['ok'] ?? false)) {
                Log::warning('IPN PayDunya : facture '.$token.' illisible chez PayDunya — rien appliqué pour l’instant.');

                return response()->json(['received' => false], 202);
            }
            if ($status !== $verif['status']) {
                Log::warning('IPN PayDunya : '.$token.' annoncé « '.$status.' », PayDunya dit « '.$verif['status'].' » — on suit PayDunya.');
            }
            $status = $verif['status'];
            if (($verif['amount'] ?? 0) > 0) {
                $invoice['total_amount'] = $verif['amount'];
            }
            if (! empty($verif['custom_data']) && is_array($verif['custom_data'])) {
                $custom = $verif['custom_data'];
            }
            if (! in_array($status, ['completed', 'cancelled', 'failed'], true)) {
                return response()->json(['received' => true]);
            }
            // Le montant payé doit être celui de la transaction.
            $existante = \App\Models\Transaction::where('provider_token', $token)->first();
            if ($existante && ($verif['amount'] ?? 0) > 0 && (int) $verif['amount'] !== (int) $existante->amount) {
                $alerte = '🚨 IPN : montant PayDunya '.$verif['amount'].' ≠ transaction #'.$existante->id.' ('.$existante->amount.') — rien appliqué.';
                Log::critical($alerte);
                app(\App\Services\NotificationEquipe::class)->alerte($alerte);

                return response()->json(['received' => false], 409);
            }
        }

        // Transfert Mobile Money → Mobile Money de l'espace connecté : rien à créditer,
        // le paiement confirmé (relu chez PayDunya ci-dessus) lance le versement
        // (App\Services\Transferts), une seule fois même si l'IPN arrive en double.
        // Le coffre de la banque (20 oct. 2026) : un dépôt confirmé entre au coffre, une seule fois.
        if (($custom['kind'] ?? null) === 'coffre') {
            if ($token && $status && $mode !== 'test') {
                \App\Services\Coffres::surPaiement((string) $token, (string) $status,
                    (int) ($invoice['total_amount'] ?? 0), $data['fail_reason'] ?? ($invoice['fail_reason'] ?? null));
            }

            return response()->json(['received' => true]);
        }

        if (($custom['kind'] ?? null) === 'transfert') {
            if ($token && $status && $mode !== 'test') {
                \App\Services\Transferts::surPaiement((string) $token, (string) $status,
                    (int) ($invoice['total_amount'] ?? 0), $data['fail_reason'] ?? ($invoice['fail_reason'] ?? null));
            }

            return response()->json(['received' => true]);
        }

        // Envoi d'argent public : il n'y a ici ni marchand ni solde a crediter.
        // Le service enchaine de lui-meme sur le versement au destinataire, et
        // sait ne le faire qu'une fois meme si l'IPN nous parvient en double.
        if (($custom['kind'] ?? null) === 'envoi') {
            if ($token && $status && $mode !== 'test') {
                // On transmet le motif de l'operateur quand il y en a un :
                // PayDunya le laisse souvent vide, mais quand il est la il
                // explique tout (solde insuffisant, compte inactif...).
                app(\App\Services\EnvoiArgent::class)->surPaiement(
                    $token,
                    $status,
                    $data['fail_reason'] ?? ($invoice['fail_reason'] ?? null),
                );
            }

            return response()->json(['received' => true]);
        }

        /*
         * Bac à sable : rien à créer et rien à créditer, mais l'essai du marchand
         * existe chez nous — son statut doit suivre, sinon il reste « en attente »
         * pour toujours. `confirm` ne touche aucun solde pour une transaction de
         * test, et ne fait rien du tout si elle n'existe pas.
         */
        if ($token && $status && $mode === 'test') {
            Payments::confirm($token, $status, [
                'name'  => $customer['name'] ?? null,
                'email' => $customer['email'] ?? null,
                'phone' => $customer['phone'] ?? null,
            ]);

            return response()->json(['received' => true]);
        }

        if ($token && $status) {
            $link = PaymentLink::where('token', $custom['link_token'] ?? '')->first();
            $userId = $custom['user_id'] ?? optional($link)->user_id;

            if ($userId) {
                // Garantit qu'une transaction existe (idempotent), puis applique le statut.
                Payments::initiate([
                    'user_id'         => $userId,
                    'payment_link_id' => optional($link)->id,
                    'type'            => ($custom['kind'] ?? null) === 'deposit' ? 'deposit' : null,
                    'country'         => $custom['country'] ?? null,
                    'method'          => $custom['method'] ?? null,
                    'amount'          => (int) ($invoice['total_amount'] ?? 0),
                    'name'            => $customer['name'] ?? null,
                    'email'           => $customer['email'] ?? null,
                    'phone'           => $customer['phone'] ?? null,
                    'token'           => $token,
                    'env'             => 'live',
                ], 'pending');

                Payments::confirm($token, $status, [
                    'name'  => $customer['name'] ?? null,
                    'email' => $customer['email'] ?? null,
                    'phone' => $customer['phone'] ?? null,
                ]);
            }
        }

        return response()->json(['received' => true]);
    }
}
