<?php

namespace App\Http\Controllers;

use App\Models\LienRetrait;
use App\Services\DepotsCrypto;
use App\Services\LiensRetrait;
use App\Services\OperatorStatus;
use App\Services\RetraitsArgent;
use App\Support\Pays;
use App\Support\TchinPin;
use Illuminate\Http\Request;

/**
 * Les liens de retrait (18 oct. 2026) : créés, modifiés, renvoyés, annulés par le marchand
 * (page Liens) ; ouverts et retirés par le bénéficiaire (/retrait/{token}).
 */
class LienRetraitController extends Controller
{
    protected function regles(): array
    {
        return [
            'moyen'   => 'required|in:momo,crypto',
            'pays'    => 'nullable|required_if:moyen,momo|string|size:2',
            'devise'  => 'nullable|required_if:moyen,crypto|string|max:8',
            'montant' => 'required|numeric|min:0.000001|max:100000000',
            'email'   => 'required|email:rfc|max:160',
            'message' => 'nullable|string|max:255',
            'titre'       => 'required|string|max:80',
            'description' => 'nullable|string|max:255',
            'image'       => 'nullable|image|max:2048',
            'env'     => 'required|in:sandbox,live',
            'pin'     => 'nullable|string|max:12',
        ];
    }

    /** En réel, le Tchin PIN du marchand confirme (c'est de l'argent qui sortira de son solde). */
    protected function pinOk(Request $request, array $data): ?string
    {
        if ($data['env'] !== 'live') {
            return null;
        }
        try {
            TchinPin::verifier($request->user(), (string) ($data['pin'] ?? ''));
        } catch (\Throwable $e) {
            return $e->getMessage() ?: 'Tchin PIN incorrect.';
        }

        return null;
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->regles());
        if ($erreur = $this->pinOk($request, $data)) {
            return back()->withErrors(['retrait' => $erreur])->withInput();
        }
        $data['image'] = $request->hasFile('image') ? $request->file('image')->store('liens-retrait', 'public') : null;
        try {
            $l = LiensRetrait::enregistrer($request->user(), $data);
        } catch (\DomainException $e) {
            return back()->withErrors(['retrait' => $e->getMessage()])->withInput();
        }

        return back()->with('ok', 'Lien de retrait envoyé à '.$l->email.'.')->with('retrait_cree', $l->url());
    }

    public function update(Request $request, LienRetrait $lien)
    {
        abort_unless($lien->user_id === $request->user()->id, 404);
        $data = $request->validate($this->regles());
        if ($erreur = $this->pinOk($request, $data)) {
            return back()->withErrors(['retrait' => $erreur])->withInput();
        }
        $data['image'] = $request->hasFile('image') ? $request->file('image')->store('liens-retrait', 'public') : null;
        try {
            LiensRetrait::enregistrer($request->user(), $data, $lien);
        } catch (\DomainException $e) {
            return back()->withErrors(['retrait' => $e->getMessage()])->withInput();
        }

        return back()->with('ok', 'Lien de retrait modifié.');
    }

    public function renvoyer(Request $request, LienRetrait $lien)
    {
        abort_unless($lien->user_id === $request->user()->id, 404);
        if ($lien->statut !== 'ouvert') {
            return back()->withErrors(['retrait' => 'Ce lien a déjà été utilisé.']);
        }

        return LiensRetrait::envoyer($lien)
            ? back()->with('ok', 'E-mail renvoyé à '.$lien->email.'.')
            : back()->withErrors(['retrait' => 'L’e-mail n’a pas pu partir. Réessayez plus tard.']);
    }

    public function annuler(Request $request, LienRetrait $lien)
    {
        abort_unless($lien->user_id === $request->user()->id, 404);
        try {
            LiensRetrait::annuler($lien);
        } catch (\DomainException $e) {
            return back()->withErrors(['retrait' => $e->getMessage()]);
        }

        return back()->with('ok', 'Lien de retrait annulé.');
    }

    /* ---------- Le bénéficiaire ---------- */

    public function show(LienRetrait $lien)
    {
        $lien = LiensRetrait::suivre($lien);
        $u = $lien->user;
        if ($lien->moyen === 'choix') {
            return $this->showChoix($lien);
        }

        // Les pays et les réseaux qui VERSENT, avec leur taux pour ce marchand (frais pris dans le montant).
        $pays = [];
        $reseaux = [];
        if ($lien->moyen === 'momo') {
            foreach (Pays::actifs() as $p) {
                $liste = [];
                foreach (config('operators.methods.'.$p['code'], []) as $m) {
                    if (! RetraitsArgent::verse($p['code'], $m['code'])) {
                        continue;
                    }
                    $d = LiensRetrait::devisArgent($u, $lien, $p['code'], $m['code']);
                    $liste[] = ['code' => $m['code'], 'nom' => $m['name'], 'logo' => asset('images/operators/'.$m['img']), 'frais' => $d['frais'], 'net' => $d['net']];
                }
                if ($liste) {
                    $pays[] = ['code' => $p['code'], 'nom' => $p['code'] === 'BF' ? 'Burkina' : $p['name'], 'dial' => $p['dial'], 'drapeau' => asset('images/country/'.$p['flag'])];
                    $reseaux[$p['code']] = $liste;
                }
            }
        }

        return view('pages.retrait-lien', [
            'lien'    => $lien,
            'pays'    => $pays,
            'reseaux' => $reseaux,
            'crypto'  => $lien->moyen === 'crypto' ? [
                'nom' => DepotsCrypto::DEVISES[$lien->devise]['nom'], 'logo' => DepotsCrypto::logo($lien->devise),
                'taux' => LiensRetrait::tauxCrypto($u, $lien->devise),
            ] : null,
        ]);
    }

    /** « Recevoir » au choix du client (19 oct. 2026) : l'application en tête, Mobile Money ou crypto. */
    protected function showChoix(LienRetrait $lien)
    {
        $u = $lien->user;
        $app = $lien->api_app_id ? \App\Models\ApiApp::find($lien->api_app_id) : null;
        $moyens = \App\Services\VersementsChoix::moyens($lien);
        $pays = [];
        $reseaux = [];
        if (in_array('momo', $moyens, true)) {
            foreach (Pays::actifs() as $p) {
                $liste = [];
                foreach (config('operators.methods.'.$p['code'], []) as $m) {
                    if (! RetraitsArgent::verse($p['code'], $m['code'])) {
                        continue;
                    }
                    $d = \App\Services\VersementsChoix::devisArgent($lien, $p['code'], $m['code']);
                    $liste[] = ['code' => $m['code'], 'nom' => $m['name'], 'logo' => asset('images/operators/'.$m['img']), 'frais' => $d['frais'], 'net' => $d['net']];
                }
                if ($liste) {
                    $pays[] = ['code' => $p['code'], 'nom' => $p['code'] === 'BF' ? 'Burkina' : $p['name'], 'dial' => $p['dial'], 'drapeau' => asset('images/country/'.$p['flag'])];
                    $reseaux[$p['code']] = $liste;
                }
            }
        }
        $cryptos = [];
        if (in_array('crypto', $moyens, true)) {
            foreach (LiensRetrait::cryptos() as $c) {
                $n = \App\Services\VersementsChoix::unites($lien, $c);
                if ($n <= 0) {
                    continue;
                }
                $cryptos[] = ['code' => $c, 'nom' => DepotsCrypto::DEVISES[$c]['nom'], 'logo' => DepotsCrypto::logo($c), 'unites' => $n,
                    'taux' => \App\Services\VersementsChoix::taux($u, $c), 'minimum' => LiensRetrait::minimum($c)];
            }
        }

        return view('pages.retrait-choix', [
            'lien' => $lien, 'app' => $app, 'moyens' => $moyens, 'pays' => $pays, 'reseaux' => $reseaux, 'cryptos' => $cryptos,
            'fraisMarchand' => \App\Services\VersementsChoix::fraisMarchand($lien),
        ]);
    }

    public function retirer(Request $request, LienRetrait $lien)
    {
        $data = $request->validate($lien->moyen === 'choix'
            ? ['moyen' => 'required|in:momo,crypto', 'pays' => 'required_if:moyen,momo|nullable|string|size:2', 'methode' => 'required_if:moyen,momo|nullable|string|max:40',
                'telephone' => 'required_if:moyen,momo|nullable|string|max:20', 'devise' => 'required_if:moyen,crypto|nullable|string|max:8',
                'adresse' => 'required_if:moyen,crypto|nullable|string|max:120', 'memo' => 'nullable|string|max:120']
            : ($lien->moyen === 'momo'
            ? ['pays' => 'required|string|size:2', 'methode' => 'required|string|max:40', 'telephone' => 'required|string|max:20']
            : ['adresse' => 'required|string|max:120', 'memo' => 'nullable|string|max:120']));
        try {
            LiensRetrait::retirer($lien, $data);
        } catch (\DomainException $e) {
            return back()->withErrors(['retrait' => $e->getMessage()])->withInput();
        }

        return redirect()->route('retrait.lien', ['lien' => $lien->token] + ($request->query('vue') === 'feuille' ? ['embed' => 1, 'vue' => 'feuille'] : []));
    }

    public function etat(LienRetrait $lien)
    {
        $lien = LiensRetrait::suivre($lien);

        return response()->json(['statut' => $lien->statut])->header('Cache-Control', 'no-store');
    }
}
