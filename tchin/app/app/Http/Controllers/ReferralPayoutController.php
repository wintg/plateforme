<?php

namespace App\Http\Controllers;

use App\Models\CountryBalance;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FeeSchedule;
use App\Services\OperatorStatus;
use App\Services\Paydunya;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sortie des gains de parrainage.
 *
 *  - transfer() : vers son propre solde marchand d'un pays. Aucun frais :
 *                 l'argent reste chez Tchin, on déplace juste une ligne.
 *  - withdraw() : vers un numéro mobile money. Frais identiques à un retrait
 *                 marchand, puisque le décaissement coûte à Tchin.
 *
 * Dans les deux cas, les gains sont réservés de façon ATOMIQUE avant tout appel
 * externe : impossible de sortir deux fois le même montant.
 */
class ReferralPayoutController extends Controller
{
    protected function countries(): array
    {
        return \App\Support\Pays::codes();
    }

    /** Débit conditionnel en une seule requête : 0 ligne = gains insuffisants. */
    protected function reserve(User $u, int $amount): bool
    {
        return (bool) User::where('id', $u->id)
            ->where('referral_balance_momo', '>=', $amount)
            ->decrement('referral_balance_momo', $amount);
    }

    protected function giveBack(User $u, int $amount): void
    {
        User::where('id', $u->id)->increment('referral_balance_momo', $amount);
    }

    /* ============ Gains -> solde marchand (sans frais) ============ */

    public function transfer(Request $request)
    {
        $u = $request->user();

        $data = $request->validate([
            'country' => 'required|string|size:2',
            'amount'  => 'required|integer|min:500|max:100000000', // dès 500 F (17 oct. 2026, comme le cashback)
        ]);

        if (! in_array($data['country'], $this->countries(), true)) {
            return back()->withErrors(['gains' => 'Pays non pris en charge.']);
        }

        $amount = (int) $data['amount'];

        if (! $this->reserve($u, $amount)) {
            return back()->withErrors(['gains' => 'Gains de parrainage insuffisants.']);
        }

        // Si l'écriture échoue, les gains réservés sont rendus (17 oct. 2026 : ils étaient perdus).
        try {
        DB::transaction(function () use ($u, $data, $amount) {
            CountryBalance::firstOrCreate(['user_id' => $u->id, 'country' => $data['country']], ['balance' => 0])
                ->increment('balance', $amount);
            $u->increment('balance', $amount);

            Transaction::create([
                'user_id'        => $u->id,
                'type'           => 'referral_transfer',
                'country'        => $data['country'],
                'method'         => 'referral',
                'method_name'    => 'Gains de parrainage',
                'amount'         => $amount,
                'fee'            => 0,
                'net'            => $amount,
                'status'         => 'completed',
                'env'            => 'live',
                'provider_token' => 'reft_'.Str::lower(Str::random(16)),
                'credited'       => true,
                'source'         => 'dashboard',
            ]);
        });
        } catch (\Throwable $e) {
            $this->giveBack($u, $amount);
            \Illuminate\Support\Facades\Log::error('Gains parrainage vers solde : '.$e->getMessage(), ['user' => $u->id]);

            return back()->withErrors(['gains' => 'Une erreur est survenue, vos gains sont intacts. Réessayez.']);
        }

        return back()->with('ok', number_format($amount, 0, ',', ' ').' FCFA ajoutés à votre solde '.$data['country'].'.');
    }

    /* ============ Gains -> mobile money (avec frais) ============ */

    public function withdraw(Request $request, Paydunya $paydunya)
    {
        $u = $request->user();

        // 17 oct. 2026 (demandé) : les gains ne vont plus que sur un solde Tchin, comme le cashback.
        return back()->withErrors(['gains' => 'Vos gains se placent sur votre solde Tchin, sans frais.']);

        if (($u->kyc_status ?? 'none') !== 'approved') {
            return back()->withErrors(['gains' => 'Votre compte doit être vérifié pour retirer vos gains.']);
        }
        // Contrôle d'intégrité : aucune transaction trafiquée, solde cohérent (App\Support\Sceau).
        if (! \App\Support\Sceau::compteSain($u->id)) {
            return back()->withErrors(['gains' => 'Retrait suspendu par un contrôle de sécurité. Notre équipe vérifie votre compte, contactez le support.']);
        }

        $data = $request->validate([
            'country' => 'required|string|size:2',
            'method'  => 'required|string|max:60',
            'phone'   => 'required|string|max:20',
            'amount'  => 'required|integer|min:500|max:100000000',
        ]);

        $methods = collect(config('operators.methods.'.$data['country'], []))
            ->where('active', true)->pluck('code')->all();
        if (! in_array($data['method'], $methods, true)) {
            return back()->withErrors(['gains' => 'Moyen de retrait indisponible pour ce pays.']);
        }

        $amount = (int) $data['amount'];

        // Mêmes frais qu'un retrait marchand : ils sont pris DANS le montant demandé.
        $quote = FeeSchedule::quotePayout($amount, $data['country'], $u->id);
        $fee   = (int) $quote['fee'];
        $net   = $amount - $fee;

        if ($net < 200) {
            return back()->withErrors(['gains' => 'Montant trop faible : après frais, il resterait moins de 200 FCFA à envoyer.']);
        }

        if (! $this->reserve($u, $amount)) {
            return back()->withErrors(['gains' => 'Gains de parrainage insuffisants.']);
        }

        $po = $paydunya->payout($data['method'], $data['phone'], $net, url('/api/paydunya/ipn'));
        OperatorStatus::record($data['method'], $po['ok'], $po['message'] ?? ($po['error'] ?? null));

        if (! $po['ok']) {
            $this->giveBack($u, $amount);

            return back()->withErrors(['gains' => $po['error'] ?? 'Retrait refusé par le service de paiement.']);
        }

        Transaction::create([
            'user_id'        => $u->id,
            'type'           => 'referral_payout',
            'country'        => $data['country'],
            'method'         => $data['method'],
            'method_name'    => 'Gains — '.Payments::methodName($data['method']),
            'amount'         => $amount,
            'fee'            => $fee,
            'net'            => $net,
            'customer_phone' => $data['phone'],
            'status'         => ($po['status'] ?? 'success') === 'pending' ? 'pending' : 'completed',
            'env'            => 'live',
            'provider_token' => $po['token'] ?? ('refw_'.Str::lower(Str::random(14))),
            'credited'       => true,
            'source'         => 'dashboard',
        ]);

        return back()->with('ok', 'Retrait de '.number_format($net, 0, ',', ' ').' FCFA envoyé sur le '.$data['phone'].'.');
    }
}
