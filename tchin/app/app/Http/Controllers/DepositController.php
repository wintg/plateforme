<?php

namespace App\Http\Controllers;

use App\Models\FraisMarchand;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Services\OperatorStatus;
use App\Services\Paydunya;
use App\Services\Payments;
use App\Services\RechargesCroisees;
use App\Support\NumerosMobile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DepositController extends Controller
{
    /** Montant rechargé (ce qui arrive sur le solde), tous réseaux Mobile Money. */
    public const MINIMUM = 200;

    public const MAXIMUM = 1_500_000;

    /**
     * Les réseaux où il faut composer un code APRÈS la demande pour finaliser
     * (doc SoftPay de PayDunya) ; si le message de PayDunya en donne un, c'est
     * lui qui compte.
     */
    public const CODE_APRES = [
        'free-money-senegal' => '#150#',
        'moov-burkina'       => '*555*6#',
        // Orange Money Mali : le client reçoit un SMS et valide par #144# avec son
        // code secret (paiement initié par le marchand, orangemali.com).
        'orange-money-mali'  => '#144#',
    ];

    /**
     * Dépôt (recharge) : le marchand crédite son propre solde pays en payant
     * par Mobile Money. Toujours en LIVE.
     *
     * Depuis le 26 sept. 2026 : le montant saisi est celui qui ARRIVE sur le
     * solde ; les frais (taux d'encaissement du réseau choisi, en base :
     * payment_methods.payin_fee) S'AJOUTENT. Il paie montant + frais, on crédite
     * le montant. Le crédit réel du solde intervient via l'IPN (webhook) une
     * fois le paiement confirmé côté opérateur (Payments::confirm crédite `net`).
     *
     * Il peut recharger un solde depuis un autre pays de la même zone (le solde
     * Togo payé avec Moov Côte d'Ivoire) : `country` est le pays d'où il paie,
     * `destination` le solde rechargé ; le transfert interne suit la
     * confirmation (App\Services\RechargesCroisees), ses frais (réglage
     * « transfert entre ses soldes ») s'ajoutent aussi.
     *
     * Frais personnalisés du marchand (FraisMarchand « depot_mobile_money »)
     * s'il en a, sinon le taux du réseau.
     *
     * La fenêtre du tableau de bord appelle en JSON ; l'ancien formulaire
     * (redirection) reste servi tel quel.
     */
    public function store(Request $request, Paydunya $paydunya)
    {
        $user = $request->user();
        $json = $request->expectsJson();
        $refus = fn (string $message, int $code = 422) => $json
            ? response()->json(['ok' => false, 'message' => $message], $code)
            : back()->withErrors(['depot' => $message]);

        if (($user->kyc_status ?? 'none') !== 'approved') {
            return $refus('Votre compte doit être vérifié pour recharger votre solde.', 403);
        }

        $data = $request->validate([
            'country'     => 'required|string|size:2',
            'destination' => 'nullable|string|size:2',
            'method'      => 'required|string|max:60',
            'phone'   => 'required|string|max:20',
            'amount'  => 'required|integer|min:'.self::MINIMUM.'|max:'.self::MAXIMUM,
            'otp'     => 'nullable|string|max:12',
        ], [
            'amount.min' => 'Le minimum est de '.number_format(self::MINIMUM, 0, ',', ' ').' FCFA.',
            'amount.max' => 'Le maximum est de '.number_format(self::MAXIMUM, 0, ',', ' ').' FCFA.',
        ]);

        // Le moyen doit exister, être actif et encaisser dans ce pays.
        $moyen = collect(config('operators.methods.'.$data['country'], []))
            ->where('active', true)->firstWhere('code', $data['method']);
        $enBase = PaymentMethod::where('type', 'mobile_money')->where('country', $data['country'])
            ->where('code', $data['method'])->where('active', true)->where('payin', true)->first();
        if (! $moyen || ! $enBase) {
            return $refus('Moyen de paiement indisponible pour ce pays.');
        }
        if (! OperatorStatus::available($data['method'], true)) {
            return $refus('Les paiements sont interrompus sur ce réseau pour le moment. Choisissez-en un autre.');
        }

        // Le solde rechargé : celui du pays d'où il paie, ou un autre pays de la même zone.
        $destination = strtoupper($data['destination'] ?? '') ?: $data['country'];
        if ($destination !== $data['country']) {
            $pays = collect(config('operators.countries', []))->pluck('code')->all();
            $comptes = config('tchin.paydunya_accounts', []);
            $xaf = config('tchin.xaf_countries', ['CM']);
            if (! in_array($destination, $pays, true) || empty($comptes[$data['country']]) || empty($comptes[$destination])) {
                return $refus('Ce solde ne peut pas être rechargé depuis ce pays.');
            }
            if (in_array($data['country'], $xaf, true) !== in_array($destination, $xaf, true)) {
                return $refus('Le Cameroun (FCFA CEMAC) et les pays UEMOA (FCFA) ont deux monnaies distinctes : rechargez depuis un pays de la même zone.');
            }
        }

        // Le numéro doit être un numéro de ce réseau (plan de numérotation du pays).
        $numero = NumerosMobile::verifier($data['country'], $data['method'], $data['phone']);
        if ($numero['ok'] === false) {
            return $refus($numero['message']);
        }

        // Moyen à code de validation : inutile d'ouvrir une facture sans le code.
        $flow = $moyen['flow'] ?? 'push';
        if ($flow === 'otp' && trim((string) ($data['otp'] ?? '')) === '') {
            return $refus('Ce moyen de paiement demande un code de validation.');
        }

        // Les frais S'AJOUTENT : il paie montant + frais, son solde reçoit le montant.
        // Depuis un autre pays, les frais de transfert entre soldes s'ajoutent aussi :
        // la recharge crédite le pays payeur du montant + ces frais, le transfert
        // les retient et le solde rechargé reçoit le montant exact.
        $montant = (int) $data['amount'];
        $fraisTransfert = $destination !== $data['country'] ? RechargesCroisees::fraisTransfert($montant) : 0;
        $net   = $montant + $fraisTransfert;
        $taux  = FraisMarchand::taux($user->id, 'depot_mobile_money') ?? round((float) $enBase->payin_fee / 100, 4);
        $fee   = (int) ceil($net * $taux - 1e-9);
        $total = $net + $fee;
        // La réduction du jour (19 oct. 2026) : si l'argent est le moyen tiré pour ce compte, prise sur nos frais.
        $remise = \App\Services\Promo::pour(\App\Services\Promo::moyenCompte($user), 'argent', $total, $fee);
        $fee   -= $remise;
        $total -= $remise;

        $store = $user->business_name ?: config('tchin.name', 'Tchin');

        // 1) Création de la facture (il paie le total).
        $inv = $paydunya->createInvoice(
            $total,
            'Recharge de solde '.config('tchin.name', 'Tchin'),
            $store,
            [
                'return_url'   => url('/tableau-de-bord?status=success'),
                'cancel_url'   => url('/tableau-de-bord?status=cancel'),
                'callback_url' => url('/api/paydunya/ipn'),
            ],
            [
                'kind'    => 'deposit',
                'user_id' => $user->id,
                'country' => $data['country'],
                'method'  => $data['method'],
            ],
            'live',
        );

        if (! $inv['ok'] || empty($inv['token'])) {
            return $refus($inv['error'] ?? 'Recharge indisponible pour le moment.', 502);
        }
        \App\Services\Promo::noter(null, (string) $inv['token'], $remise, $user->email);

        // 2) Déclenchement du paiement chez l'opérateur.
        $res = $paydunya->charge('live', $data['method'], [
            'name'    => $user->business_name ?: ($user->email ?: 'Client'),
            'email'   => $user->email,
            'phone'   => $data['phone'],
            'otp'     => $data['otp'] ?? '',
            'token'   => $inv['token'],
            'country' => $data['country'],
        ]);

        // Santé "live" de l'opérateur (auto hors-service si indispo répétée).
        OperatorStatus::record($data['method'], $res['ok'], $res['message'] ?? ($res['error'] ?? null));

        // On enregistre TOUJOURS la transaction (idempotent par token) avec son statut.
        Payments::initiate([
            'user_id' => $user->id,
            'type'    => 'deposit',
            'country' => $data['country'],
            'method'  => $data['method'],
            'amount'  => $total,
            'fee'     => $fee,
            'net'     => $net,
            'name'    => $user->business_name ?: null,
            'email'   => $user->email,
            'phone'   => $data['phone'],
            'token'   => $inv['token'],
            'env'     => 'live',
        ], $res['ok'] ? 'pending' : 'failed');

        // Recharge d'un autre pays : le transfert suivra la confirmation.
        if ($destination !== $data['country']) {
            Transaction::where('provider_token', $inv['token'])->update(['destination' => $destination, 'frais_transfert' => $fraisTransfert]);
            \App\Support\Sceau::sceller(Transaction::where('provider_token', $inv['token'])->value('id'));
        }

        if ($json) {
            if (! $res['ok'] && empty($res['url'])) {
                return $refus($res['message'] ?? $res['error'] ?? 'Recharge refusée par le service de paiement.');
            }

            // Ce que le client doit faire ensuite, selon le réseau :
            //  - un code USSD à composer pour finaliser (Yas SN #150#, Moov BF *555*6#…) ;
            //  - Wizall : un code reçu par SMS, à renvoyer (confirmer()).
            $message = trim((string) ($res['message'] ?? ''));
            $ussd = preg_match('/[*#][0-9*#]{2,}#/', $message, $m) ? $m[0] : (self::CODE_APRES[$data['method']] ?? null);
            $confirmation = $data['method'] === 'wizall-senegal';
            if ($confirmation) {
                Cache::put('wizall_depot_'.$inv['token'], [
                    'transaction_id' => (string) ($res['transaction_id'] ?? ''),
                    'phone'          => $data['phone'],
                ], now()->addHour());
            }

            return response()->json([
                'ok'    => true,
                'token' => $inv['token'],
                'total' => $total,
                'frais' => $fee,
                'net'   => $montant,
                'destination' => $destination,
                'flow'  => $flow,
                // Wave, Orange Money Sénégal, Djamo : il valide dans l'application.
                'url'   => $res['url'] ?? null,
                'liens' => $res['liens'] ?? [],
                'ussd'  => $ussd,
                'confirmation' => $confirmation,
            ]);
        }

        // Redirection opérateur (Wave / Orange Money / Djamo) : le client valide là-bas.
        if (! empty($res['url'])) {
            return redirect()->away($res['url']);
        }

        if ($res['ok']) {
            // Le crédit du solde arrive via l'IPN une fois confirmé.
            return back()->with('ok', 'Recharge de '.number_format($net, 0, ',', ' ').' FCFA en cours — confirmez sur votre téléphone ('.$data['phone'].').');
        }

        return back()->withErrors(['depot' => $res['message'] ?? $res['error'] ?? 'Recharge refusée par le service de paiement.']);
    }

    /**
     * Wizall Sénégal, 2e étape : le code reçu par SMS. Tant que le code n'est
     * pas renvoyé, le paiement ne peut pas aboutir.
     */
    public function confirmer(Request $request, string $token, Paydunya $paydunya)
    {
        $tx = Transaction::where('provider_token', $token)->where('user_id', $request->user()->id)
            ->where('type', 'deposit')->firstOrFail();
        $code = trim((string) $request->validate(['code' => 'required|string|max:12'])['code']);
        $infos = Cache::get('wizall_depot_'.$token);
        if ($tx->status !== 'pending' || ! $infos || $infos['transaction_id'] === '') {
            return response()->json(['ok' => false, 'message' => 'Ce paiement ne peut plus être confirmé. Relancez la recharge.'], 422);
        }
        $res = $paydunya->wizallConfirm($code, $infos['phone'], $infos['transaction_id']);
        if (! $res['ok']) {
            return response()->json(['ok' => false, 'message' => 'Code refusé par Wizall. Vérifiez-le et réessayez.'], 422);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Où en est cette recharge ? (la fenêtre d'attente le demande toutes les
     * 4 secondes). L'IPN de PayDunya la finalise d'ordinaire en quelques
     * secondes ; s'il tarde, on relit la facture chez PayDunya (au plus une fois
     * toutes les 15 secondes) par le même chemin que payins:reconcile.
     */
    public function etat(Request $request, string $token, Paydunya $paydunya)
    {
        $tx = Transaction::where('provider_token', $token)->where('user_id', $request->user()->id)
            ->where('type', 'deposit')->firstOrFail();

        if ($tx->status === 'pending' && $tx->created_at->lt(now()->subSeconds(20))
            && Cache::add('depot_verifie_'.$tx->id, 1, 15)) {
            try {
                $res = $paydunya->invoiceStatus($tx->env ?: 'live', $token);
                if (($res['ok'] ?? false) && in_array($res['status'], ['completed', 'failed', 'cancelled'], true)) {
                    Payments::confirm($token, $res['status'], $res['customer'] ?? []);
                    $tx->refresh();
                }
            } catch (\Throwable $e) {
                Log::warning('Recharge '.$tx->id.' : vérification impossible — '.$e->getMessage());
            }
        }

        // Payé depuis un autre pays : le transfert vers le solde rechargé, tout de suite.
        if (RechargesCroisees::enAttente($tx)) {
            RechargesCroisees::transferer($tx);
            $tx->refresh();
        }
        $croisee = $tx->destination && $tx->destination !== $tx->country;
        // Refusé en moins de 20 s : l'opérateur n'a même pas envoyé la demande au
        // téléphone (solde insuffisant, pas de compte Mobile Money, compte bloqué…).
        $rapide = in_array($tx->status, ['failed', 'cancelled'], true)
            && abs($tx->created_at->diffInSeconds($tx->updated_at)) <= 20;

        return response()->json([
            'statut'    => $tx->status,
            'rapide'    => $rapide,
            'net'       => (int) $tx->net - (int) ($croisee ? $tx->frais_transfert : 0),
            'pays'      => $croisee ? $tx->destination : $tx->country,
            'transfere' => ! $croisee || (bool) $tx->transfere_at,
            // Le cashback de ce dépôt (Tchin), une fois réussi.
            'cashback'  => $tx->status === 'completed' ? \App\Services\Cashbacks::deTransaction($tx->id) : null,
        ]);
    }
}
