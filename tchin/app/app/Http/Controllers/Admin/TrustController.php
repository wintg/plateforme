<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Les logos du bandeau « ils nous font confiance ».
 *
 * La liste vit en JSON dans un seul réglage plutôt que dans des emplacements
 * numérotés : on peut en poser autant qu'on veut, et en retirer un ne laisse
 * pas de trou à combler.
 */
class TrustController extends Controller
{
    protected const CLE = 'trust_logos';

    /** La liste, toujours un tableau — même si le réglage est vide ou abîmé. */
    public static function logos(): array
    {
        $brut = json_decode((string) Setting::get(self::CLE, '[]'), true);

        return is_array($brut) ? array_values(array_filter($brut, fn ($l) => filled($l['url'] ?? null))) : [];
    }

    public function edit()
    {
        return view('admin.confiance', ['logos' => self::logos()]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'logos'     => 'nullable|array|max:30',
            // Pas de SVG : il peut porter du JavaScript et serait servi depuis
            // notre domaine.
            'logos.*'   => 'file|mimes:png,jpg,jpeg,webp,gif|max:2048',
            'noms'      => 'nullable|array',
            'noms.*'    => 'nullable|string|max:60',
        ], [
            'logos.*.mimes' => 'Un logo doit être un PNG, JPG, WEBP ou GIF.',
            'logos.*.max'   => 'Un logo ne doit pas dépasser 2 Mo.',
            'logos.max'     => 'Trente logos au maximum en une fois.',
        ]);

        $logos = self::logos();

        // Renommage des logos déjà en place.
        foreach ((array) $request->input('noms', []) as $i => $nom) {
            if (isset($logos[$i])) {
                $logos[$i]['nom'] = trim((string) $nom);
            }
        }

        // Les nouveaux fichiers viennent s'ajouter à la suite.
        foreach ((array) $request->file('logos', []) as $fichier) {
            if (! $fichier) {
                continue;
            }
            $chemin = $fichier->store('confiance', 'public');
            $logos[] = ['url' => Storage::disk('public')->url($chemin), 'nom' => ''];
        }

        Setting::put(self::CLE, json_encode(array_values($logos), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return back()->with('ok', 'Bandeau enregistré.');
    }

    public function destroy(Request $request)
    {
        $i = (int) $request->input('index', -1);
        $logos = self::logos();

        if (! isset($logos[$i])) {
            return back()->with('ok', 'Ce logo n’existe plus.');
        }

        $retire = $logos[$i];
        unset($logos[$i]);
        Setting::put(self::CLE, json_encode(array_values($logos), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        // Le fichier suit le logo : le garder encombrerait le disque sans que
        // rien n'y renvoie plus.
        $prefixe = Storage::disk('public')->url('');
        if (str_starts_with($retire['url'] ?? '', $prefixe)) {
            Storage::disk('public')->delete(substr($retire['url'], strlen($prefixe)));
        }

        return back()->with('ok', 'Logo retiré.');
    }
}
