<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\AccueilCartes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Les images des cartes de l'accueil (« Ce que vous pouvez faire avec Tchin »), 17 oct. 2026.
 * Une image par carte, à fond transparent ; une nouvelle remplace l'ancienne (dont le fichier est supprimé).
 */
class AccueilController extends Controller
{
    public function edit()
    {
        return view('admin.accueil', ['cartes' => AccueilCartes::cartes()]);
    }

    public function update(Request $request)
    {
        $cles = array_column(AccueilCartes::definitions(), 'cle');
        $request->validate([
            'images'   => 'nullable|array',
            // Pas de SVG : il peut porter du JavaScript et serait servi depuis notre domaine.
            'images.*' => 'file|mimes:png,webp,gif|max:4096',
        ], [
            'images.*.mimes' => 'Une image doit être un PNG, WEBP ou GIF (fond transparent).',
            'images.*.max'   => 'Une image ne doit pas dépasser 4 Mo.',
        ]);

        $images = AccueilCartes::images();
        $n = 0;
        foreach ((array) $request->file('images', []) as $cle => $fichier) {
            if (! $fichier || ! in_array($cle, $cles, true)) {
                continue;
            }
            $this->supprimerFichier($images[$cle] ?? null);
            $images[$cle] = Storage::disk('public')->url($fichier->store('accueil', 'public'));
            $n++;
        }
        Setting::put(AccueilCartes::REGLAGE, json_encode($images, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return back()->with('ok', $n ? ($n > 1 ? $n.' images enregistrées.' : 'Image enregistrée.') : 'Aucune image choisie.');
    }

    public function destroy(Request $request)
    {
        $cle = (string) $request->input('cle');
        $images = AccueilCartes::images();
        if (isset($images[$cle])) {
            $this->supprimerFichier($images[$cle]);
            unset($images[$cle]);
            Setting::put(AccueilCartes::REGLAGE, json_encode($images, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }

        return back()->with('ok', 'Image retirée.');
    }

    protected function supprimerFichier(?string $url): void
    {
        $prefixe = Storage::disk('public')->url('');
        if ($url && str_starts_with($url, $prefixe)) {
            Storage::disk('public')->delete(substr($url, strlen($prefixe)));
        }
    }
}
