<?php

namespace App\Http\Controllers;

use App\Services\Savings;
use Illuminate\Http\Request;

class SavingsController extends Controller
{
    /** Codes pays supportés. */
    protected function countries(): array
    {
        return collect(config('operators.countries'))->pluck('code')->all();
    }

    protected function garde(Request $request): ?string
    {
        // 20 oct. 2026 : l'épargne est retirée (le coffre reste seul) ; plus rien ne passe par ici.
        abort(404);


        if (($request->user()->kyc_status ?? 'none') !== 'approved') {
            return 'Votre compte doit être vérifié pour utiliser l’épargne.';
        }
        if ($request->user()->blocked ?? false) {
            return 'Votre compte est momentanément suspendu.';
        }

        return null;
    }

    public function deposit(Request $request)
    {
        if ($erreur = $this->garde($request)) {
            return back()->withErrors(['epargne' => $erreur]);
        }

        $data = $request->validate([
            'country' => 'required|string|size:2',
            'amount'  => 'required|integer|min:'.Savings::MIN.'|max:100000000',
        ]);

        if (! in_array($data['country'], $this->countries(), true)) {
            return back()->withErrors(['epargne' => 'Pays non pris en charge.']);
        }

        [$ok, $erreur] = Savings::deposit($request->user(), $data['country'], (int) $data['amount']);

        return $ok
            ? back()->with('ok', number_format((int) $data['amount'], 0, ',', ' ').' FCFA placés sur votre épargne.')
            : back()->withErrors(['epargne' => $erreur]);
    }

    public function withdraw(Request $request)
    {
        if ($erreur = $this->garde($request)) {
            return back()->withErrors(['epargne' => $erreur]);
        }

        $data = $request->validate([
            'country' => 'required|string|size:2',
            'amount'  => 'required|integer|min:1|max:100000000',
        ]);

        if (! in_array($data['country'], $this->countries(), true)) {
            return back()->withErrors(['epargne' => 'Pays non pris en charge.']);
        }

        [$ok, $erreur] = Savings::withdraw($request->user(), $data['country'], (int) $data['amount']);

        return $ok
            ? back()->with('ok', number_format((int) $data['amount'], 0, ',', ' ').' FCFA revenus sur votre solde.')
            : back()->withErrors(['epargne' => $erreur]);
    }
}
