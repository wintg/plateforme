<?php

namespace App\Http\Controllers;

use App\Models\Envoi;
use App\Services\EnvoiArgent;
use Illuminate\Http\Request;

/**
 * Page publique d'envoi d'argent : d'un mobile money vers un autre, sans compte.
 *
 * Le visiteur choisit d'où part l'argent, où il arrive, les deux numéros et le
 * montant ; on lui annonce les frais et ce que le destinataire touchera, puis
 * on débite. Le versement, lui, est déclenché par l'IPN — voir EnvoiArgent.
 */
class EnvoiController extends Controller
{
    public function __construct(protected EnvoiArgent $envois) {}

    /** Pays et moyens, tels que les attend la vue. */
    protected function catalogue(): array
    {
        $pays = collect(config('operators.countries'))
            // array_merge et non « + » : l'union de tableaux garde la cle de
            // gauche, le drapeau serait reste un simple nom de fichier.
            ->map(fn ($c) => array_merge($c, ['flag' => asset('images/country/'.$c['flag'])]))
            ->values()->all();

        $moyens = collect(config('operators.methods'))
            ->map(fn ($liste) => collect($liste)
                ->where('active', true)
                ->map(fn ($m) => [
                    'code' => $m['code'],
                    'name' => $m['name'],
                    'img'  => asset('images/operators/'.$m['img']),
                    // Encaisser et verser sont deux canaux distincts chez le
                    // fournisseur : celui-ci peut très bien prendre l'argent
                    // d'un réseau sans pouvoir en verser sur le même. Un réseau
                    // sert donc au départ ou à l'arrivée selon celui des deux
                    // qui répond.
                    'encaissement' => \App\Services\OperatorStatus::available($m['code'], true),
                    'versement'    => \App\Services\OperatorStatus::availableForPayout($m['code']),
                ])->values()->all())
            ->all();

        return [$pays, $moyens];
    }

    public function index()
    {
        [$pays, $moyens] = $this->catalogue();

        return view('envoi.index', [
            'pays'    => $pays,
            'moyens'  => $moyens,
            'frais'   => (float) config('tchin.envoi.frais', 0.06),
            'min'     => (int) config('tchin.envoi.min', 500),
            'max'     => (int) config('tchin.envoi.max', 100_000),
            'parJour' => (int) config('tchin.envoi.par_jour', 2),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'from_country' => 'required|string|size:2',
            'from_method'  => 'required|string|max:60',
            'from_phone'   => 'required|string|max:30',
            'to_country'   => 'required|string|size:2',
            'to_method'    => 'required|string|max:60',
            'to_phone'     => 'required|string|max:30',
            'montant'      => 'required|integer',
            'otp'          => 'nullable|string|max:20',
        ]);

        // Les moyens doivent exister et appartenir au pays annoncé : sans cette
        // vérification, un formulaire trafiqué pourrait viser n'importe quoi.
        foreach ([['from_country', 'from_method'], ['to_country', 'to_method']] as [$cp, $cm]) {
            $connus = collect(config('operators.methods.'.$d[$cp], []))->where('active', true)->pluck('code');
            if (! $connus->contains($d[$cm])) {
                return back()->withInput()->withErrors([$cm => 'Ce moyen n’est pas disponible dans ce pays.']);
            }
        }

        // Le Cameroun est en franc CFA d'Afrique centrale (XAF), les six autres
        // pays en franc CFA d'Afrique de l'Ouest (XOF). Les deux monnaies ne
        // circulent pas entre elles : la page l'empeche deja, mais un
        // formulaire trafique ne doit pas passer non plus.
        if (($d['from_country'] === 'CM') !== ($d['to_country'] === 'CM')) {
            return back()->withInput()->withErrors([
                'to_country' => 'Le Cameroun n’échange qu’avec le Cameroun : il utilise une autre monnaie.',
            ]);
        }

        if ($erreur = EnvoiArgent::limite($d['from_phone'], (int) $d['montant'])) {
            return back()->withInput()->withErrors(['montant' => $erreur]);
        }

        // Ne jamais encaisser ce qu'on ne pourra pas reverser. Le fournisseur
        // ferme parfois le canal de retrait d'un réseau tout en laissant son
        // encaissement ouvert : sans ce garde-fou, l'argent du client part de
        // chez lui et reste coincé chez nous.
        $obstacle = \App\Services\OperatorStatus::obstacleAuVersement(
            app(\App\Services\Paydunya::class),
            $d['to_method'],
            EnvoiArgent::chiffres($d['to_phone']),
            (int) $d['montant']);

        if ($obstacle !== null) {
            return back()->withInput()->withErrors(['to_method' => $obstacle]);
        }

        $envoi = $this->envois->creer($d, $request->ip());
        $res   = $this->envois->payer($envoi, $d);

        if (! $res['ok']) {
            return redirect()->route('envoi.suivi', $envoi->reference)->withErrors(['paiement' => $res['message']]);
        }

        if ($res['action'] === 'redirect' && $res['redirect_url']) {
            return redirect()->away($res['redirect_url']);
        }

        return redirect()->route('envoi.suivi', $envoi->reference);
    }

    public function suivi(string $reference)
    {
        $envoi = Envoi::where('reference', $reference)->firstOrFail();

        [$pays, $moyens] = $this->catalogue();
        $nomMoyen = function (string $paysCode, string $code) use ($moyens) {
            return collect($moyens[$paysCode] ?? [])->firstWhere('code', $code)['name'] ?? $code;
        };
        $nomPays = collect($pays)->pluck('name', 'code');

        return view('envoi.suivi', [
            'envoi'      => $envoi,
            'nomPaysDe'  => $nomPays[$envoi->from_country] ?? $envoi->from_country,
            'nomPaysVers' => $nomPays[$envoi->to_country] ?? $envoi->to_country,
            'nomMoyenDe' => $nomMoyen($envoi->from_country, $envoi->from_method),
            'nomMoyenVers' => $nomMoyen($envoi->to_country, $envoi->to_method),
        ]);
    }
}
