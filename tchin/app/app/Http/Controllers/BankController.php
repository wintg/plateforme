<?php

namespace App\Http\Controllers;

use App\Models\BankContract;
use App\Models\CountryBalance;
use App\Models\SavingsAccount;
use App\Models\SavingsEntry;
use App\Services\Savings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Entrée de la banque.
 *
 * Tant que le contrat d'ouverture n'est pas signé, c'est lui — et lui seul —
 * que le titulaire voit : ni en-tête, ni barre de navigation, juste le texte
 * à compléter et à signer.
 */
class BankController extends Controller
{
    /**
     * La banque ouvre en 2027. D'ici là, la navigation présente une feuille au
     * lieu d'y mener, et un lien direct revient à l'accueil — sauf pour les
     * invités, qui la voient telle qu'elle sera livrée.
     */
    public function index(Request $request)
    {
        if (! $request->user()?->accesBanque()) {
            return redirect()->route('dashboard');
        }

        // Pas de banque sans identité vérifiée : le bouton de la barre est grisé,
        // et qui tape l'adresse est renvoyé à la vérification.
        if (($request->user()->kyc_status ?? 'none') !== 'approved') {
            return redirect()->route('profil', ['onglet' => 'kyc'])
                ->with('info', 'Vérifiez votre identité pour ouvrir la banque.');
        }

        return $this->page($request);
    }

    /** Ce que la banque affiche : le contrat tant qu'il n'est pas signé, puis l'épargne. */
    protected function page(Request $request)
    {
        $u = $request->user();
        abort_unless($u?->accesBanque(), 404);

        // Le contrat du coffre, version 2.0 (20 oct. 2026), prérempli avec la vérification d'identité.
        $contrat = BankContract::courant($u);

        if (! $contrat->estSigne()) {
            return view('pages.contrat', ['c' => $contrat]);
        }

        return view('pages.banque', [
            'contrat' => $contrat,
            // Le coffre (App\Services\Coffres) : ce que la fenêtre de création charge, et les coffres du titulaire.
            'coffreCfg' => [
                'pays'      => \App\Services\Coffres::catalogue($u),
                'coffres'   => \App\Services\Coffres::liste($u),
                'paysDefaut' => $u->country,
                'frequences' => \App\Services\Coffres::FREQUENCES,
                'durees'    => \App\Services\Coffres::DUREES,
                'min'       => \App\Services\Coffres::MINIMUM,
                'max'       => \App\Services\Coffres::MAXIMUM,
                'pin'       => \App\Support\TchinPin::defini($u),
                'routes'    => [
                    'liste' => route('coffres.liste'), 'devis' => route('coffres.devis'), 'creer' => route('coffres.creer'),
                    'arreter' => route('coffres.arreter', ['jeton' => '00000000-0000-0000-0000-000000000000']),
                    'reprendre' => route('coffres.reprendre', ['jeton' => '00000000-0000-0000-0000-000000000000']),
                ],
            ],
        ]);
    }

    /**
     * Le 1er du mois prochain, en toutes lettres. La locale de l'application
     * n'est pas française : on écrit le mois nous-mêmes, comme ailleurs.
     */
    protected function prochainVersement(): string
    {
        $mois = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
                 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $d = now()->addMonthNoOverflow()->startOfMonth();

        return '1er '.$mois[$d->month];
    }

    /** Tout ce que le volet épargne affiche, pays par pays. */
    protected function epargne($u): array
    {
        $pays    = collect(config('operators.countries'))->keyBy('code');
        $soldes  = CountryBalance::where('user_id', $u->id)->pluck('balance', 'country');
        $comptes = SavingsAccount::where('user_id', $u->id)->get()->keyBy('country');

        $mois = [1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

        $mouvements = SavingsEntry::where('user_id', $u->id)
            ->latest('id')->limit(60)->get()->groupBy('country');

        // Les pays où il y a quelque chose : un solde, ou déjà de l'épargne.
        $codes = $soldes->keys()->merge($comptes->keys())->unique()
            ->filter(fn ($c) => $pays->has($c))->values();

        if ($codes->isEmpty()) {
            $codes = collect([$pays->has($u->country) ? $u->country : $pays->keys()->first()]);
        }

        return $codes->map(function ($code) use ($pays, $soldes, $comptes, $mouvements, $mois) {
            $a = $comptes->get($code);

            return [
                'code'       => $code,
                'name'       => $pays[$code]['name'],
                'flag'       => asset('images/country/'.$pays[$code]['flag']),
                'epargne'    => $a ? (int) $a->balance : 0,
                'dispo'      => (int) ($soldes[$code] ?? 0),
                'interets'   => $a ? (int) $a->interest_total : 0,
                'courus'     => $a ? (int) floor(Savings::running($a)) : 0,
                'projection' => $a ? Savings::projection($a) : 0,
                'mouvements' => collect($mouvements->get($code, []))->map(fn ($m) => [
                    'id'     => $m->id,
                    'type'   => $m->type,
                    'amount' => (int) $m->amount,
                    'label'  => match ($m->type) {
                        'deposit'  => 'Dépôt',
                        'withdraw' => 'Retrait',
                        default    => 'Intérêts versés',
                    },
                    'date'   => $m->created_at->day.' '.$mois[$m->created_at->month].' '.$m->created_at->format('H:i'),
                ])->values()->all(),
            ];
        })->values()->all();
    }
}
