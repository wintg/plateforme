<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * Les adresses des réseaux citées en pied de page.
 *
 * Elles vivent dans les réglages plutôt que dans le code : une chaîne qui
 * déménage ou un compte qu'on ouvre ne doit pas demander un déploiement. Un
 * champ laissé vide fait disparaître l'icône du pied de page — c'est la façon
 * de retirer un réseau.
 */
class SocialController extends Controller
{
    public function edit()
    {
        $reseaux = collect(config('tchin.socials', []))->map(fn ($r) => $r + [
            'url' => Setting::get($r['cle'], $r['cle'] === 'whatsapp_url' ? config('tchin.whatsapp_url') : ''),
        ])->all();

        return view('admin.social', [
            'reseaux' => $reseaux,
            'wintg'   => (array) config('tchin.wintg', []),
        ]);
    }

    public function update(Request $request)
    {
        $cles = collect(config('tchin.socials', []))->pluck('cle')->all();

        $regles = [];
        foreach ($cles as $cle) {
            $regles[$cle] = 'nullable|url|max:255';
        }

        $request->validate($regles, array_combine(
            array_map(fn ($c) => $c.'.url', $cles),
            array_fill(0, count($cles), 'Cette adresse doit être un lien valide (https://…).'),
        ));

        // On écrit même une valeur vide : c'est ainsi qu'on retire un réseau.
        foreach ($cles as $cle) {
            if ($request->has($cle)) {
                Setting::put($cle, trim((string) $request->input($cle)));
            }
        }

        return back()->with('ok', 'Réseaux enregistrés.');
    }
}
