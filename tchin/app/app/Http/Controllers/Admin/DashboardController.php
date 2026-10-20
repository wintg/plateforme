<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KycSubmission;
use App\Models\Transaction;
use App\Models\Envoi;
use App\Models\User;
use App\Services\Paydunya;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, Paydunya $paydunya)
    {
        $period = $request->input('period', '30'); // today | 7 | 30 | all
        $since = match ($period) {
            'today' => now()->startOfDay(),
            '7'     => now()->subDays(7),
            'all'   => null,
            default => now()->subDays(30),
        };

        // Base : transactions LIVE (les transactions de test n'entrent pas dans les chiffres).
        $live = fn () => Transaction::where('env', 'live')
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since));

        $completed = fn () => (clone $live())->where('status', 'completed');

        $stats = [
            'revenue'      => (int) (clone $completed())->sum('fee'),
            'volume_payin' => (int) (clone $completed())->whereIn('type', ['payment', 'payin'])->sum('amount'),
            'tx_completed' => (clone $completed())->count(),
            'pending'      => (clone $live())->where('status', 'pending')->count(),
            'failed'       => (clone $live())->where('status', 'failed')->count(),
            'test_count'   => Transaction::where('env', 'sandbox')->when($since, fn ($q) => $q->where('created_at', '>=', $since))->count(),
            // Globaux (non filtrés par période)
            'merchants'         => User::count(),
            'merchants_blocked' => User::where('blocked', true)->count(),
            'clients'           => Transaction::whereNotNull('customer_email')->distinct('customer_email')->count('customer_email'),
            'kyc_pending'       => KycSubmission::where('status', 'pending')->count(),
        ];

        /*
         | Envois d'argent publics.
         |
         | C'est un canal a part : ni marchand, ni application, ni solde credite,
         | donc rien de tout cela n'apparait dans `transactions`. Sans ce bloc,
         | le revenu affiche par le tableau de bord serait faux — il oublierait
         | tout simplement les frais d'envoi.
         */
        $envois  = fn () => Envoi::query()->when($since, fn ($q) => $q->where('created_at', '>=', $since));
        $aboutis = [Envoi::VERSE, Envoi::TERMINE];

        $stats['envois_count']  = (clone $envois())->whereIn('status', $aboutis)->count();
        $stats['envois_volume'] = (int) (clone $envois())->whereIn('status', $aboutis)->sum('amount');
        $stats['envois_frais']  = (int) (clone $envois())->whereIn('status', $aboutis)->sum('fee');
        $stats['envois_echecs'] = (clone $envois())->where('status', Envoi::ECHOUE)->count();
        $stats['envois_encours'] = (clone $envois())->whereIn('status', [Envoi::EN_ATTENTE, Envoi::PAYE])->count();

        // Hors periode, volontairement : un dossier encaisse sans versement le
        // mois dernier l'est toujours aujourd'hui, et quelqu'un attend son argent.
        $stats['envois_bloques'] = Envoi::where('status', Envoi::A_REMBOURSER)->count();

        // Ce que la plateforme a reellement gagne, les deux canaux confondus.
        $stats['revenu_total'] = $stats['revenue'] + $stats['envois_frais'];

        // Les corridors qui marchent : d'ou vers ou l'argent circule vraiment.
        $envoisTrajets = (clone $envois())->whereIn('status', $aboutis)
            ->selectRaw("from_country as de, to_country as vers, count(*) c, coalesce(sum(amount),0) volume, coalesce(sum(fee),0) frais")
            ->groupBy('de', 'vers')->orderByDesc('volume')->limit(6)->get();

        // Ventilation par type (live, complété).
        $byType = (clone $completed())
            ->selectRaw('type, COUNT(*) c, COALESCE(SUM(amount),0) amount, COALESCE(SUM(fee),0) fee')
            ->groupBy('type')->get();

        // Top marchands par commissions générées.
        $topMerchants = (clone $completed())
            ->selectRaw('user_id, COALESCE(SUM(fee),0) fees, COALESCE(SUM(amount),0) volume, COUNT(*) c')
            ->groupBy('user_id')->orderByDesc('fees')->limit(5)->get()
            ->map(function ($r) {
                $u = User::find($r->user_id);
                $r->name = $u ? ($u->business_name ?: $u->email) : '—';

                return $r;
            });

        $balance = $paydunya->balance();
        $from = $since?->toDateString(); // borne de date à propager aux liens KPI (null = tout)

        return view('admin.dashboard', compact('stats', 'balance', 'byType', 'topMerchants', 'period', 'from', 'envoisTrajets'));
    }
}
