<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\Paydunya;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WithdrawController extends Controller
{
    /**
     * Retrait : décaisse l'argent d'un solde pays vers un numéro mobile money.
     * Si le pays de réception diffère du pays source, on fait d'abord un transfert
     * compte-à-compte PayDunya (sans frais), puis on décaisse. Frais de retrait : 3,5%.
     */
    public function store(Request $request, Paydunya $paydunya)
    {
        // Fermé le 30 sept. 2026 : les retraits passent par la fenêtre Retrait, qui demande
        // le Tchin PIN (RetraitArgentController). Ce formulaire n'était plus appelé.
        return back()->withErrors(['retrait' => 'Faites vos retraits depuis la fenêtre Retrait de votre tableau de bord.']);

        $user = $request->user();

        if (($user->kyc_status ?? 'none') !== 'approved') {
            return back()->withErrors(['retrait' => 'Votre compte doit être vérifié pour effectuer un retrait.']);
        }

        $data = $request->validate([
            'from'            => 'required|string|size:2',
            'amount'          => 'required|integer|min:500|max:100000000',
            'receive_country' => 'required|string|size:2',
            'method'          => 'required|string|max:60',
            'phone'           => 'required|string|max:20',
        ]);

        $accounts = config('tchin.paydunya_accounts', []);
        if (empty($accounts[$data['from']]) || empty($accounts[$data['receive_country']])) {
            return back()->withErrors(['retrait' => 'Pays non pris en charge.']);
        }

        // On vérifie AVANT de réserver les fonds : le canal de retrait d'un
        // réseau peut être fermé chez le fournisseur alors qu'il encaisse
        // toujours. Échouer ici ne coûte rien ; échouer après la réservation
        // oblige à défaire un débit.
        $obstacle = \App\Services\OperatorStatus::obstacleAuVersement(
            $paydunya, $data['method'], preg_replace('/\D+/', '', $data['phone']), (int) $data['amount']);

        if ($obstacle !== null) {
            return back()->withErrors(['retrait' => $obstacle]);
        }

        // Retrait avec conversion inter-zones impossible (UEMOA XOF ↔ Cameroun CEMAC XAF).
        $xaf = config('tchin.xaf_countries', ['CM']);
        if ($data['from'] !== $data['receive_country']
            && (in_array($data['from'], $xaf, true) !== in_array($data['receive_country'], $xaf, true))) {
            return back()->withErrors(['retrait' => "Retrait impossible entre le Cameroun (FCFA CEMAC) et les pays UEMOA (FCFA) : ce sont deux monnaies distinctes. Retirez dans la même zone que votre solde source."]);
        }

        $amount = (int) $data['amount'];
        // Frais de retrait selon la grille (pays de réception + volume mensuel de retraits du marchand).
        $quote  = \App\Services\FeeSchedule::quotePayout($amount, $data['receive_country'], $user->id);
        $fee    = $quote['fee'];
        $net    = $amount - $fee;

        /*
         * Le solde d'un seul pays ne doit pas bloquer un retrait.
         *
         * Les six pays de l'UEMOA partagent la même monnaie : si le pays
         * demandé ne couvre pas la somme, on rapatrie le complément depuis les
         * autres soldes du marchand avant de continuer. Chaque rapatriement est
         * un transfert entre ses soldes, facturé au taux habituel, et il
         * apparaît tel quel dans son historique.
         */
        // Contrôle d'intégrité : aucune transaction trafiquée, solde cohérent (App\Support\Sceau).
        if (! \App\Support\Sceau::compteSain($user->id)) {
            return back()->withErrors(['retrait' => 'Retrait suspendu par un contrôle de sécurité. Notre équipe vérifie votre compte, contactez le support.']);
        }

        $renfort = app(\App\Services\Reequilibrage::class)->rassembler($user, $data['from'], $amount);
        if (! $renfort['ok']) {
            return back()->withErrors(['retrait' => $renfort['message'] ?? 'Solde insuffisant sur le pays source.']);
        }

        // Réservation ATOMIQUE des fonds (anti double-dépense / TOCTOU) :
        // débit conditionnel en une seule requête SQL ; 0 ligne = solde insuffisant.
        $reserved = \App\Models\CountryBalance::where('user_id', $user->id)
            ->where('country', $data['from'])
            ->where('balance', '>=', $amount)
            ->decrement('balance', $amount);
        if (! $reserved) {
            return back()->withErrors(['retrait' => 'Solde insuffisant sur le pays source.']);
        }
        $user->decrement('balance', $amount);

        $refund = function () use ($user, $data, $amount) {
            \App\Models\CountryBalance::where('user_id', $user->id)->where('country', $data['from'])->increment('balance', $amount);
            $user->increment('balance', $amount);
        };

        $callback = url('/api/paydunya/ipn');

        // 1) Pays différent : on amène d'abord le net dans le compte du pays de réception (sans frais).
        if ($data['from'] !== $data['receive_country']) {
            $mv = $paydunya->accountTransfer($accounts[$data['from']], $accounts[$data['receive_country']], $net, $callback);
            if (! $mv['ok']) {
                $refund();

                return back()->withErrors(['retrait' => $mv['error'] ?? 'Transfert interne refusé.']);
            }
        }

        // 2) Décaissement vers le numéro mobile (débite le compte du pays de réception).
        $po = $paydunya->payout($data['method'], $data['phone'], $net, $callback);
        if (! $po['ok']) {
            $refund();

            return back()->withErrors(['retrait' => $po['error'] ?? 'Retrait refusé par le service de paiement.']);
        }

        // 3) Fonds déjà réservés : on enregistre simplement la transaction.
        $tx = DB::transaction(function () use ($user, $data, $amount, $fee, $net, $po) {
            return Transaction::create([
                'user_id'        => $user->id,
                'type'           => 'payout',
                'country'        => $data['from'],
                'method'         => $data['method'],
                'method_name'    => Payments::methodName($data['method']),
                'amount'         => $amount,
                'fee'            => $fee,
                'net'            => $net,
                'customer_phone' => $data['phone'],
                'status'         => ($po['status'] ?? 'success') === 'pending' ? 'pending' : 'completed',
                'env'            => 'live',
                'provider_token' => $po['token'] ?? ('wd_'.Str::lower(Str::random(14))),
                'credited'       => true,
                'source'         => 'dashboard',
            ]);
        });

        // Commission de parrainage (silencieuse : rien n'est affiché au marchand).
        // Si le retrait part en 'pending', c'est le réconciliateur qui la versera.
        \App\Services\Referral::award($tx);

        $message = 'Retrait de '.number_format($net, 0, ',', ' ').' FCFA envoyé sur le '.$data['phone'].'.';

        // Dire ce qu'on a déplacé : le marchand verra ces lignes dans son
        // historique, autant qu'il sache d'où elles viennent.
        if (! empty($renfort['mouvements'])) {
            $message .= ' Pour le couvrir, nous avons rapatrié '.implode(', ', $renfort['mouvements'])
                .' (frais de transfert : '.number_format($renfort['frais'], 0, ',', ' ').' FCFA).';
        }

        return back()->with('ok', $message);
    }
}
