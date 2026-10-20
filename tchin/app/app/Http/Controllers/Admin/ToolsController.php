<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentLink;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Outils transversaux de l'administration : recherche globale et exports.
 */
class ToolsController extends Controller
{
    /** Recherche unique : marchands, transactions, liens, clients. */
    public function search(Request $request)
    {
        $q = trim((string) $request->input('q', ''));

        $marchands = $transactions = $liens = collect();
        $clients = collect();

        if (mb_strlen($q) >= 2) {
            $marchands = User::where(fn ($w) => $w->where('business_name', 'like', "%{$q}%")
                    ->orWhere('owner_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%"))
                ->orderByDesc('id')->limit(12)->get();

            $transactions = Transaction::with('user')
                ->where(fn ($w) => $w->where('provider_token', 'like', "%{$q}%")
                    ->orWhere('customer_email', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%")
                    ->orWhere('customer_name', 'like', "%{$q}%")
                    ->orWhere('method_name', 'like', "%{$q}%"))
                ->orderByDesc('id')->limit(12)->get();

            $liens = PaymentLink::with('user')
                ->where(fn ($w) => $w->where('title', 'like', "%{$q}%")->orWhere('slug', 'like', "%{$q}%"))
                ->orderByDesc('id')->limit(12)->get();

            $clients = Transaction::whereNotNull('customer_email')
                ->where(fn ($w) => $w->where('customer_email', 'like', "%{$q}%")->orWhere('customer_name', 'like', "%{$q}%"))
                ->selectRaw('customer_email, MAX(customer_name) as customer_name, COUNT(*) as nb, MAX(created_at) as vu')
                ->groupBy('customer_email')->orderByDesc('nb')->limit(12)->get();
        }

        return view('admin.search', compact('q', 'marchands', 'transactions', 'liens', 'clients'));
    }

    /* ------------------------------------------------------------------ */

    /** Fabrique un CSV téléchargeable sans charger toute la table en mémoire. */
    protected function csv(string $nom, array $entetes, callable $lignes): StreamedResponse
    {
        return response()->stream(function () use ($entetes, $lignes) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");           // BOM : Excel lit les accents
            fputcsv($sortie, $entetes, ';');
            $lignes(function (array $ligne) use ($sortie) { fputcsv($sortie, $ligne, ';'); });
            fclose($sortie);
        }, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$nom.'-'.now()->format('Y-m-d').'.csv"',
        ]);
    }

    public function exportMerchants()
    {
        return $this->csv('marchands',
            ['ID', 'Entreprise', 'Responsable', 'Email', 'Téléphone', 'Pays', 'KYC', 'Bloqué', 'Solde', 'Inscrit le'],
            function (callable $ecrire) {
                User::orderBy('id')->chunk(500, function ($lot) use ($ecrire) {
                    foreach ($lot as $u) {
                        $ecrire([$u->id, $u->business_name, $u->owner_name, $u->email, $u->phone,
                                 $u->country, $u->kyc_status ?: 'none', $u->blocked ? 'oui' : 'non',
                                 (int) $u->balance, $u->created_at?->format('d/m/Y H:i')]);
                    }
                });
            });
    }

    public function exportTransactions(Request $request)
    {
        $env = $request->input('env');

        return $this->csv('transactions',
            ['ID', 'Date', 'Marchand', 'Type', 'Pays', 'Moyen', 'Montant', 'Frais', 'Net', 'Statut', 'Env', 'Référence', 'Client'],
            function (callable $ecrire) use ($env) {
                Transaction::with('user')->when($env, fn ($q) => $q->where('env', $env))
                    ->orderBy('id')->chunk(500, function ($lot) use ($ecrire) {
                        foreach ($lot as $t) {
                            $ecrire([$t->id, $t->created_at?->format('d/m/Y H:i'),
                                     $t->user?->business_name ?: $t->user?->email, $t->type, $t->country,
                                     $t->method_name, (int) $t->amount, (int) $t->fee, (int) $t->net,
                                     $t->status, $t->env, $t->provider_token, $t->customer_email]);
                        }
                    });
            });
    }

    public function exportClients()
    {
        return $this->csv('clients',
            ['Email', 'Nom', 'Téléphone', 'Transactions', 'Volume', 'Dernier paiement'],
            function (callable $ecrire) {
                Transaction::whereNotNull('customer_email')
                    ->selectRaw('customer_email, MAX(customer_name) as nom, MAX(customer_phone) as tel, COUNT(*) as nb, COALESCE(SUM(amount),0) as volume, MAX(created_at) as dernier')
                    ->groupBy('customer_email')->orderByDesc('nb')
                    ->chunk(500, function ($lot) use ($ecrire) {
                        foreach ($lot as $c) {
                            $ecrire([$c->customer_email, $c->nom, $c->tel, $c->nb, (int) $c->volume, $c->dernier]);
                        }
                    });
            });
    }
}
