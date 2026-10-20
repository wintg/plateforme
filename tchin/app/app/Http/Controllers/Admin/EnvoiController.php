<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Envoi;
use App\Services\EnvoiArgent;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Suivi des envois d'argent publics.
 *
 * Deux usages : voir passer le flux, et surtout rattraper les opérations
 * bloquées. Un envoi « à rembourser » signifie que nous avons encaissé sans
 * avoir pu verser — l'argent est chez nous, quelqu'un l'attend. Ces lignes
 * remontent en tête et ne doivent jamais dormir.
 */
class EnvoiController extends Controller
{
    public function __construct(protected EnvoiArgent $envois) {}

    /** Mêmes périodes que le tableau de bord, pour que les chiffres se recoupent. */
    public const PERIODES = ['today' => 'Aujourd’hui', '7' => '7 jours', '30' => '30 jours', 'all' => 'Tout'];

    protected function depuis(string $periode): ?\Illuminate\Support\Carbon
    {
        return match ($periode) {
            'today' => now()->startOfDay(),
            '7'     => now()->subDays(7),
            'all'   => null,
            default => now()->subDays(30),
        };
    }

    /** La requête filtrée, partagée entre l'écran et l'export. */
    protected function filtrer(Request $request)
    {
        $depuis = $this->depuis((string) $request->query('periode', '30'));
        $statut = (string) $request->query('statut', '');
        $q      = trim((string) $request->query('q', ''));

        return Envoi::query()
            ->when($depuis, fn ($r) => $r->where('created_at', '>=', $depuis))
            ->when($statut !== '', fn ($r) => $r->where('status', $statut))
            ->when($q !== '', function ($r) use ($q) {
                $chiffres = preg_replace('/\D/', '', $q);
                $r->where(function ($w) use ($q, $chiffres) {
                    $w->where('reference', 'like', '%'.$q.'%');
                    if ($chiffres !== '') {
                        $w->orWhere('from_phone', 'like', '%'.$chiffres.'%')
                          ->orWhere('to_phone', 'like', '%'.$chiffres.'%');
                    }
                });
            });
    }

    public function index(Request $request)
    {
        $periode = (string) $request->query('periode', '30');
        $base    = $this->filtrer($request);

        // Les dossiers bloqués passent devant : de l'argent y dort.
        $liste = (clone $base)
            ->orderByRaw('case when status = ? then 0 else 1 end', [Envoi::A_REMBOURSER])
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        // Le volume ne compte que ce qui est réellement arrivé au destinataire.
        $abouti = [Envoi::VERSE, Envoi::TERMINE];

        return view('admin.envois', [
            'liste'    => $liste,
            'periode'  => $periode,
            'periodes' => self::PERIODES,
            'statut'   => (string) $request->query('statut', ''),
            'q'        => trim((string) $request->query('q', '')),
            'stats'    => [
                'total'   => (clone $base)->count(),
                'volume'  => (int) (clone $base)->whereIn('status', $abouti)->sum('amount'),
                'frais'   => (int) (clone $base)->whereIn('status', $abouti)->sum('fee'),
                'en_cours' => (clone $base)->whereIn('status', [Envoi::EN_ATTENTE, Envoi::PAYE, Envoi::VERSE])->count(),
                // Hors période : un dossier bloqué reste bloqué, quelle que soit la vue.
                'a_rembourser' => Envoi::where('status', Envoi::A_REMBOURSER)->count(),
            ],
            'compteurs' => (clone $base)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    /** Fiche complète : la chronologie, les deux jambes, et les jetons du fournisseur. */
    public function show(Envoi $envoi)
    {
        $nomPays  = collect(config('operators.countries'))->pluck('name', 'code');
        $nomMoyen = collect(config('operators.methods'))->flatten(1)->pluck('name', 'code');

        return view('admin.envoi-detail', [
            'envoi'        => $envoi,
            'nomPaysDe'    => $nomPays[$envoi->from_country] ?? $envoi->from_country,
            'nomPaysVers'  => $nomPays[$envoi->to_country] ?? $envoi->to_country,
            'nomMoyenDe'   => $nomMoyen[$envoi->from_method] ?? $envoi->from_method,
            'nomMoyenVers' => $nomMoyen[$envoi->to_method] ?? $envoi->to_method,
        ]);
    }

    /** Export CSV de la sélection courante, filtres compris. */
    public function export(Request $request): StreamedResponse
    {
        $base = $this->filtrer($request)->orderByDesc('id');
        $nom  = 'envois-'.now()->format('Y-m-d-Hi').'.csv';

        return response()->streamDownload(function () use ($base) {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 : sans lui, Excel massacre les accents.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Reference', 'Cree', 'Statut', 'Pays depart', 'Reseau depart', 'Numero depart',
                           'Pays arrivee', 'Reseau arrivee', 'Numero arrivee', 'Montant', 'Frais', 'Recu',
                           'Paye le', 'Verse le', 'Motif'], ';');

            $base->chunk(200, function ($lot) use ($out) {
                foreach ($lot as $e) {
                    fputcsv($out, [
                        $e->reference, $e->created_at, $e->libelle(),
                        $e->from_country, $e->from_method, $e->from_phone,
                        $e->to_country, $e->to_method, $e->to_phone,
                        $e->amount, $e->fee, $e->net,
                        $e->paid_at, $e->sent_at, str_replace(["\n", "\r"], ' ', (string) $e->motif),
                    ], ';');
                }
            });
            fclose($out);
        }, $nom, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Relance le versement d'un envoi bloqué.
     *
     * Réservé aux lignes « à rembourser » : ailleurs, un second versement
     * paierait le destinataire deux fois.
     */
    public function relancer(Envoi $envoi)
    {
        if ($envoi->status !== Envoi::A_REMBOURSER) {
            return back()->withErrors(['envoi' => 'Seul un envoi à rembourser peut être relancé.']);
        }

        $this->envois->verser($envoi);
        $envoi->refresh();

        return back()->with('ok', $envoi->status === Envoi::A_REMBOURSER
            ? 'Le versement a de nouveau échoué : '.$envoi->motif
            : 'Versement relancé — '.$envoi->reference.' est maintenant en « '.$envoi->libelle().' ».');
    }

    /** Marque un envoi comme remboursé à la main, hors plateforme. */
    public function rembourser(Request $request, Envoi $envoi)
    {
        if ($envoi->status !== Envoi::A_REMBOURSER) {
            return back()->withErrors(['envoi' => 'Cet envoi n’est pas en attente de remboursement.']);
        }

        $res = $this->envois->rembourser($envoi);

        return $res['ok']
            ? back()->with('ok', $envoi->reference.' — '.$res['message'])
            : back()->withErrors(['envoi' => 'Remboursement impossible : '.$res['message']]);
    }

    /**
     * L'argent a été rendu autrement (espèces, virement, geste commercial) :
     * on clôt le dossier sans rien envoyer. Distinct du vrai remboursement,
     * pour qu'on ne puisse plus croire qu'un clic a rendu l'argent.
     */
    public function marquerRembourse(Request $request, Envoi $envoi)
    {
        if ($envoi->status !== Envoi::A_REMBOURSER) {
            return back()->withErrors(['envoi' => 'Cet envoi n’est pas en attente de remboursement.']);
        }

        $note = trim((string) $request->input('note'));

        $envoi->update([
            'status'        => Envoi::REMBOURSE,
            'refunded_at'   => now(),
            'next_retry_at' => null,
            'motif'         => trim($envoi->motif."\nMarqué remboursé à la main, hors plateforme"
                .($note !== '' ? ' — '.$note : '').'.'),
        ]);

        return back()->with('ok', $envoi->reference.' est marqué remboursé (hors plateforme).');
    }
}
