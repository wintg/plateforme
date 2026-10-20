<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\CountryBalance;
use App\Models\Transaction;
use App\Services\Paydunya;
use App\Services\PayoutReconciler;
use Illuminate\Http\Request;

class TreasuryController extends Controller
{
    /** Rafraîchit le statut des retraits restés « en attente » (success → completed, failed → remboursé). */
    public function reconcile(PayoutReconciler $reconciler)
    {
        $r = $reconciler->run();
        // Action qui modifie des soldes réels (finalisation/remboursement) → tracée au journal.
        AdminAuditLog::record('treasury.reconcile', null, $r);

        return back()->with('ok', "Statuts rafraîchis : {$r['completed']} complété(s), {$r['failed']} échoué(s)/remboursé(s), {$r['pending']} encore en attente (sur {$r['checked']} vérifié(s)).");
    }

    public function index(Paydunya $paydunya)
    {
        $balance = $paydunya->balance(); // soldes PayDunya plateforme (par pays)

        // Engagements marchands = Σ des soldes country_balances par pays.
        $liabilities = CountryBalance::selectRaw('country, COALESCE(SUM(balance),0) total')
            ->groupBy('country')->pluck('total', 'country');

        // Le prestataire renvoie des chaînes du genre « 1 470.00 XAF » : il faut
        // en extraire le nombre, sans quoi aucun solde ne s'affiche.
        $pdBalances = [];
        $devises    = [];
        $extras     = [];
        foreach (($balance['balances'] ?? []) as $k => $v) {
            $montant = self::montant($v);
            if ($montant === null) {
                continue;
            }
            $code = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $k));
            $devise = preg_match('/([A-Z]{3})\s*$/', (string) $v, $m) ? $m[1] : null;

            // Un compte hors des sept pays (« OLD CI » par exemple) est montré à part.
            if (strlen($code) === 2) {
                $pdBalances[$code] = $montant;
                $devises[$code]    = $devise;
            } else {
                $extras[] = ['label' => (string) $k, 'amount' => $montant, 'currency' => $devise];
            }
        }

        $accounts = config('tchin.paydunya_accounts', []);
        $countries = collect(config('operators.countries'))->map(fn ($c) => [
            'code'     => $c['code'],
            'name'     => $c['name'],
            'account'  => $accounts[$c['code']] ?? null,
            'pd'       => $pdBalances[$c['code']] ?? null,
            'currency' => $devises[$c['code']] ?? null,
            'due'      => (int) ($liabilities[$c['code']] ?? 0),
        ])->all();

        $pending = Transaction::with('user')
            ->whereIn('type', ['payout', 'transfer'])->where('status', 'pending')
            ->where('env', 'live') // trésorerie = argent réel uniquement (exclut le sandbox)
            ->latest()->take(40)->get();

        return view('admin.treasury', compact('countries', 'balance', 'pending', 'extras'));
    }

    /**
     * Lit un montant tel que le prestataire l'écrit : « 10.00 XOF », « 1 470,00 »,
     * ou déjà un nombre. Renvoie null si rien d'exploitable.
     */
    public static function montant($v): ?int
    {
        if (is_int($v) || is_float($v)) {
            return (int) round($v);
        }
        if (! is_string($v)) {
            return null;
        }

        $n = preg_replace('/[^0-9.,-]/', '', $v);          // on ne garde que les chiffres
        if ($n === '') {
            return null;
        }
        if (str_contains($n, ',') && str_contains($n, '.')) {
            $n = str_replace(',', '', $n);                  // « 1,470.00 » : la virgule sépare les milliers
        } else {
            $n = str_replace(',', '.', $n);                 // « 1470,00 » : la virgule est décimale
        }

        return is_numeric($n) ? (int) round((float) $n) : null;
    }

    /** Rééquilibrage compte-à-compte PayDunya entre deux pays de la plateforme (déplace de l'argent réel). */
    public function rebalance(Request $request, Paydunya $paydunya)
    {
        $data = $request->validate([
            'from'   => 'required|string|size:2|different:to',
            'to'     => 'required|string|size:2',
            'amount' => 'required|integer|min:100|max:100000000',
        ]);

        // Garde inter-zone : impossible de transférer entre XOF (UEMOA) et XAF (Cameroun).
        $xaf = config('tchin.xaf_countries', ['CM']);
        if (in_array($data['from'], $xaf, true) !== in_array($data['to'], $xaf, true)) {
            return back()->withErrors(['treasury' => 'Rééquilibrage impossible entre deux zones monétaires différentes (XOF ↔ XAF).']);
        }

        $accounts = config('tchin.paydunya_accounts', []);
        if (empty($accounts[$data['from']]) || empty($accounts[$data['to']])) {
            return back()->withErrors(['treasury' => 'Compte PayDunya manquant pour ce pays.']);
        }

        $res = $paydunya->accountTransfer($accounts[$data['from']], $accounts[$data['to']], (int) $data['amount'], url('/api/paydunya/ipn'));

        AdminAuditLog::record('treasury.transfer', null, [
            'from'    => $data['from'],
            'to'      => $data['to'],
            'amount'  => (int) $data['amount'],
            'ok'      => $res['ok'] ?? false,
            'message' => $res['message'] ?? ($res['error'] ?? null),
        ]);

        if (! ($res['ok'] ?? false)) {
            return back()->withErrors(['treasury' => $res['error'] ?? $res['message'] ?? 'Rééquilibrage refusé par PayDunya.']);
        }

        return back()->with('ok', 'Rééquilibrage '.$data['from'].' → '.$data['to'].' de '.number_format($data['amount'], 0, ',', ' ').' FCFA envoyé.');
    }
}
