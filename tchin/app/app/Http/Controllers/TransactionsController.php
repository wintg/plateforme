<?php

namespace App\Http\Controllers;

use App\Support\AffichageTransaction;
use Illuminate\Http\Request;

/**
 * La page Transactions (refaite le 17 oct. 2026) : la liste comme sur l'accueil (sans fond, reliée
 * par la chaîne), et les statistiques dans une feuille (icône à côté du titre) : entrées et sorties
 * sur 7 jours, 30 jours et 6 mois, et la part de chaque moyen.
 */
class TransactionsController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $transactions = $u->transactions()->with(['paymentLink:id,title,logo,kind', 'apiApp:id,name,logo'])->latest()
            ->paginate($request->query('stats') === '1' ? 1 : 25); // ?stats=1 : la feuille seule, dans l'écran de droite

        return view('pages.transactions', [
            'transactions' => $transactions,
            'stats'        => $this->stats($u),
        ]);
    }

    /** Les opérations réussies et réelles des 6 derniers mois, rangées pour le graphe. */
    private function stats($u): array
    {
        $maintenant = now()->fuseau()->locale('fr');
        $debut = $maintenant->copy()->subMonths(5)->startOfMonth();
        $txs = $u->transactions()->where('status', 'completed')->where('env', 'live')
            ->where('created_at', '>=', $debut->copy()->utc())
            ->get(['type', 'amount', 'net', 'method', 'method_name', 'created_at']);

        $sens = function ($tx) {
            $type = $tx->type ?: 'payment';
            if (in_array($type, AffichageTransaction::ENTREES, true)) { return ['e', (int) $tx->net]; }
            if (in_array($type, AffichageTransaction::SORTIES, true)) { return ['s', (int) $tx->amount]; }

            return [null, 0];
        };

        $periodes = [
            '7j'  => ['nom' => '7 jours', 'depuis' => $maintenant->copy()->subDays(6)->startOfDay(), 'cle' => fn ($d) => $d->toDateString()],
            '30j' => ['nom' => '30 jours', 'depuis' => $maintenant->copy()->subDays(29)->startOfDay(), 'cle' => fn ($d) => $d->toDateString()],
            '6m'  => ['nom' => '6 mois', 'depuis' => $debut, 'cle' => fn ($d) => $d->format('Y-m')],
        ];

        // Le nom lisible de chaque moyen (« T-Money », pas « t-money-togo »).
        $nomsMoyens = collect(config('operators.methods'))->flatten(1)->pluck('name', 'code')->filter()->all();
        $nomsMoyens += ['crypto-tron' => 'TRON', 'crypto-usdt' => 'USDT', 'crypto-bnb' => 'BNB', 'crypto-sol' => 'SOL', 'crypto-ton' => 'GRAM', 'cashback' => 'Cashback Tchin'];

        $sortie = [];
        foreach ($periodes as $code => $p) {
            // Les cases du graphe, vides au départ.
            $points = [];
            if ($code === '6m') {
                for ($m = $p['depuis']->copy(); $m <= $maintenant; $m->addMonth()) {
                    $points[$m->format('Y-m')] = ['l' => rtrim($m->translatedFormat('M'), '.'), 'q' => \Illuminate\Support\Str::ucfirst($m->translatedFormat('F Y')), 'e' => 0, 's' => 0];
                }
            } else {
                for ($j = $p['depuis']->copy(); $j <= $maintenant; $j->addDay()) {
                    $points[$j->toDateString()] = [
                        'l' => $code === '7j' ? \Illuminate\Support\Str::ucfirst(rtrim($j->translatedFormat('D'), '.')) : $j->format('j'),
                        'q' => $j->isToday() ? 'Aujourd’hui' : ($j->isYesterday() ? 'Hier' : $j->translatedFormat('l j F')),
                        'e' => 0, 's' => 0,
                    ];
                }
            }
            $moyens = [];
            $nombre = 0;
            foreach ($txs as $tx) {
                $d = $tx->created_at->fuseau();
                if ($d < $p['depuis']) { continue; }
                [$s, $m] = $sens($tx);
                if (! $s) { continue; }
                $k = ($p['cle'])($d);
                if (isset($points[$k])) { $points[$k][$s] += $m; }
                $nombre++;
                $nom = match (true) {
                    $tx->method === 'kyc-api' => 'Vérification d’identité',
                    in_array($tx->type, ['transfer_in', 'transfer_out'], true) && $tx->method !== 'cashback' => 'Compte Tchin',
                    $tx->type === 'transfer' => 'Déplacement',
                    default => $nomsMoyens[$tx->method] ?? ($tx->method_name ?: 'Autre'),
                };
                $moyens[$nom] = ($moyens[$nom] ?? 0) + $m;
            }
            arsort($moyens);
            $haut = array_slice($moyens, 0, 3, true);
            if (count($moyens) > 3) { $haut['Autres'] = array_sum(array_slice($moyens, 3)); }

            $sortie[$code] = [
                'nom'    => $p['nom'],
                'points' => array_values($points),
                'nombre' => $nombre,
                'moyens' => collect($haut)->map(fn ($v, $n) => ['n' => $n, 'v' => $v])->values()->all(),
            ];
        }

        return $sortie;
    }
}
