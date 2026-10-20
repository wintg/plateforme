<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Neobanque;
use Illuminate\Http\Request;

/**
 * La néobanque : la proposer ou non, et à quels taux. Voir App\Support\Neobanque.
 */
class NeobanqueController extends Controller
{
    public function edit()
    {
        return view('admin.neobanque', [
            'active'   => Neobanque::active(),
            'epargne'  => Neobanque::tauxEpargne(),
            'pret'     => Neobanque::tauxPret(),
            'testeurs' => (array) config('tchin.bank_testers', []),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'active'  => ['nullable', 'boolean'],
            'epargne' => ['required', 'numeric', 'min:0', 'max:100'],
            'pret'    => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'epargne.required' => 'Indiquez le taux d’épargne.',
            'pret.required'    => 'Indiquez le taux de prêt.',
            'epargne.numeric'  => 'Un taux s’écrit en chiffres, par exemple 3 ou 1.5.',
            'pret.numeric'     => 'Un taux s’écrit en chiffres, par exemple 3 ou 1.5.',
            'epargne.min'      => 'Un taux ne peut pas être négatif.',
            'pret.min'         => 'Un taux ne peut pas être négatif.',
            'epargne.max'      => 'Un taux ne dépasse pas 100 %.',
            'pret.max'         => 'Un taux ne dépasse pas 100 %.',
        ]);

        Setting::put(Neobanque::EPARGNE, (string) round((float) $data['epargne'], 2));
        Setting::put(Neobanque::PRET, (string) round((float) $data['pret'], 2));
        Setting::put(Neobanque::ACTIVE, ! empty($data['active']) ? '1' : '');

        return back()->with('ok', Neobanque::active()
            ? 'Néobanque activée : la banque est ouverte à tous les marchands.'
            : 'Néobanque enregistrée : elle reste désactivée, ni épargne ni prêt ne sont proposés.');
    }
}
