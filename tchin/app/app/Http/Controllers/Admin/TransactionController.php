<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    /** Libellés lisibles des types de flux. */
    public const TYPE_LABELS = [
        'payment'      => 'Paiement',
        'payin'        => 'Paiement',
        'deposit'      => 'Recharge',
        'payout'       => 'Retrait',
        'transfer'     => 'Transfert',
        'transfer_out' => 'Envoi',
        'savings_in'   => 'Épargne (dépôt)',
        'savings_out'  => 'Épargne (retrait)',
        'transfer_in'  => 'Reçu',
        'adjustment'   => 'Ajustement',
    ];

    /** Construit la requête filtrée à partir des paramètres GET. */
    protected function filtered(Request $request)
    {
        $q = Transaction::query()->with('user');

        foreach (['status', 'env', 'country'] as $col) {
            if ($request->filled($col)) {
                $q->where($col, $request->input($col));
            }
        }
        // 'payment' et 'payin' partagent le libellé « Paiement » : filtrer l'un couvre les deux.
        if ($request->filled('type')) {
            $t = $request->input('type');
            $t === 'payment' ? $q->whereIn('type', ['payment', 'payin']) : $q->where('type', $t);
        }
        if ($request->filled('merchant')) {
            $q->where('user_id', (int) $request->input('merchant'));
        }
        // Drill-down depuis un lien de paiement (?link=TOKEN) : filtre par le lien source.
        if ($request->filled('link')) {
            $q->whereHas('paymentLink', fn ($w) => $w->where('token', $request->input('link')));
        }
        if ($request->filled('from')) {
            $q->whereDate('created_at', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('created_at', '<=', $request->input('to'));
        }
        if ($request->filled('q')) {
            $s = trim((string) $request->input('q'));
            $q->where(function ($w) use ($s) {
                $w->where('provider_token', 'like', "%{$s}%")
                    ->orWhere('customer_email', 'like', "%{$s}%")
                    ->orWhere('customer_phone', 'like', "%{$s}%")
                    ->orWhere('customer_name', 'like', "%{$s}%");
            });
        }

        return $q;
    }

    public function index(Request $request)
    {
        $base = $this->filtered($request);

        if ($request->input('export') === 'csv') {
            return $this->export((clone $base)->latest()->limit(10000)->get());
        }

        // Récap du jeu filtré (avant pagination). Le revenu (frais) ne compte que le complété.
        $sum = (clone $base)->selectRaw(
            "COUNT(*) c, COALESCE(SUM(amount),0) amount, COALESCE(SUM(net),0) net,"
            ." COALESCE(SUM(CASE WHEN status = 'completed' THEN fee ELSE 0 END),0) fee"
        )->first();

        $transactions = $base->latest()->paginate(40)->withQueryString();

        $merchants = User::orderByRaw("COALESCE(NULLIF(business_name,''), email)")
            ->get(['id', 'business_name', 'email']);

        return view('admin.transactions', compact('transactions', 'sum', 'merchants'));
    }

    protected function export($rows): StreamedResponse
    {
        $labels = self::TYPE_LABELS;

        // Neutralise l'injection de formule CSV : une cellule texte commençant par = + - @
        // (ou tab/CR) est préfixée d'une apostrophe pour qu'Excel ne l'interprète pas.
        $safe = fn ($v) => (is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) ? "'".$v : $v;

        return response()->streamDownload(function () use ($rows, $labels, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 (Excel)
            fputcsv($out, ['Date', 'Marchand', 'Email marchand', 'Type', 'Moyen', 'Pays', 'Env', 'Montant', 'Frais', 'Net', 'Statut', 'Client', 'Email client', 'Téléphone', 'Référence']);
            foreach ($rows as $t) {
                fputcsv($out, [
                    $t->created_at->format('Y-m-d H:i:s'),
                    $safe(optional($t->user)->business_name),
                    $safe(optional($t->user)->email),
                    $labels[$t->type ?? 'payment'] ?? 'Paiement',
                    $safe($t->method_name),
                    $t->country,
                    $t->env === 'sandbox' ? 'test' : 'live',
                    $t->amount, $t->fee, $t->net,
                    $t->status,
                    $safe($t->customer_name), $safe($t->customer_email), $safe($t->customer_phone),
                    $safe($t->provider_token),
                ]);
            }
            fclose($out);
        }, 'transactions-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
