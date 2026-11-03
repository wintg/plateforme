<?php

namespace App\Mail;

use App\Models\User;
use App\Support\Fuseau;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * Le relevé du mois passé, envoyé le 1er aux marchands qui l'ont activé
 * (Paramètres, Relevé mensuel par e-mail).
 *
 * Il ne compte que le réel (live) et les opérations abouties, pays par pays :
 * ce qui est entré, ce qui est sorti, les frais, et le solde d'aujourd'hui.
 */
class ReleveMensuel extends Mailable
{
    use Queueable, SerializesModels, Prenom;

    private const MOIS = [
        1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
        'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
    ];

    /** Les types qui font entrer de l'argent, et ceux qui en font sortir. */
    public const ENTREES = ['payment', 'payin', 'deposit', 'transfer_in'];

    public const SORTIES = ['payout', 'transfer_out'];

    public function __construct(public User $user, public array $releve) {}

    /**
     * Le relevé d'un compte pour le mois qui précède `$maintenant`, dans son
     * fuseau à lui. Null s'il n'a eu aucune opération : on n'envoie pas de
     * relevé vide.
     */
    public static function calculer(User $user, ?Carbon $maintenant = null): ?array
    {
        $fuseau = Fuseau::de($user);
        $debut = ($maintenant ?? now())->copy()->setTimezone($fuseau)->subMonthNoOverflow()->startOfMonth();
        $fin = $debut->copy()->endOfMonth();

        $lignes = $user->transactions()
            ->where('env', 'live')->where('status', 'completed')
            ->whereBetween('created_at', [$debut->copy()->utc(), $fin->copy()->utc()])
            ->selectRaw('country, type, COUNT(*) AS n, COALESCE(SUM(amount),0) AS montant, COALESCE(SUM(fee),0) AS frais')
            ->groupBy('country', 'type')->get();

        // Même sans opération dans le mois (3 nov. 2026) : le relevé part, avec les soldes du jour.
        $noms = collect(config('operators.countries'))->pluck('name', 'code');
        $soldes = $user->countryBalances()->pluck('balance', 'country');
        if ($lignes->isEmpty()) {
            return [
                'mois' => self::MOIS[$debut->month].' '.$debut->year, 'operations' => 0, 'entrees' => 0, 'sorties' => 0, 'frais' => 0,
                'pays' => collect(\App\Support\Pays::actifs())->map(fn ($p) => ['nom' => $p['name'], 'entrees' => 0, 'sorties' => 0,
                    'solde' => (int) ($soldes[$p['code']] ?? 0)])->sortBy('nom')->values()->all(),
            ];
        }

        $pays = $lignes->groupBy('country')->map(fn ($l, $code) => [
            'nom'     => $noms[$code] ?? $code,
            'entrees' => (int) $l->whereIn('type', self::ENTREES)->sum('montant'),
            'sorties' => (int) $l->whereIn('type', self::SORTIES)->sum('montant'),
            'solde'   => (int) ($soldes[$code] ?? 0),
        ])->sortBy('nom')->values()->all();

        return [
            'mois'       => self::MOIS[$debut->month].' '.$debut->year,
            'operations' => (int) $lignes->sum('n'),
            'entrees'    => (int) $lignes->whereIn('type', self::ENTREES)->sum('montant'),
            'sorties'    => (int) $lignes->whereIn('type', self::SORTIES)->sum('montant'),
            'frais'      => (int) $lignes->sum('frais'),
            'pays'       => $pays,
        ];
    }

    public function build()
    {
        return $this->subject('Votre relevé de '.$this->releve['mois'].' · Tchin')
            ->view('emails.releve-mensuel', [
                'prenom' => $this->prenom($this->user),
                'r'      => $this->releve,
                'url'    => route('transactions'),
            ]);
    }
}
