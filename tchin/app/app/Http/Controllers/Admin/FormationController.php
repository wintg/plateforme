<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Formation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Wintg Académie (24 oct. 2026) : écrire les formations depuis l'admin de Tchin (/wintg/academie).
 * La couverture est recadrée au format d'une miniature YouTube (16:9, 1280×720) et rangée dans
 * public_html/images/academie/couvertures/.
 */
class FormationController extends Controller
{
    public function index(Request $request)
    {
        $edit = $request->filled('modifier') ? Formation::find((int) $request->query('modifier')) : null;

        return view('admin.academie', ['formations' => Formation::orderBy('ordre')->orderByDesc('id')->get(), 'edit' => $edit]);
    }

    public function enregistrer(Request $request, ?Formation $formation = null)
    {
        $data = $request->validate([
            'titre' => 'required|string|max:160',
            'produit' => 'required|in:'.implode(',', array_keys(Formation::PRODUITS)),
            'resume' => 'nullable|string|max:400',
            'duree' => 'nullable|string|max:40',
            'niveau' => 'nullable|string|max:40',
            'objectifs' => 'nullable|string|max:2000',
            'contenu' => 'nullable|string|max:200000',
            'ordre' => 'nullable|integer|min:0|max:9999',
            'couverture' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
        ], ['couverture.image' => 'La couverture doit être une image (JPG, PNG ou WebP).']);

        $f = $formation ?? new Formation();
        $f->fill([
            'titre' => $data['titre'], 'produit' => $data['produit'], 'resume' => $data['resume'] ?? null,
            'duree' => $data['duree'] ?? null, 'niveau' => $data['niveau'] ?? null, 'objectifs' => $data['objectifs'] ?? null, 'contenu' => $data['contenu'] ?? null, 'ordre' => (int) ($data['ordre'] ?? 0),
            'publiee' => $request->boolean('publiee'),
        ]);
        if (! $f->slug) {
            $base = Str::slug($data['titre']) ?: 'formation';
            $slug = $base; $i = 2;
            while (Formation::where('slug', $slug)->exists()) { $slug = $base.'-'.$i++; }
            $f->slug = $slug;
        }
        if ($request->hasFile('couverture')) {
            $f->couverture = $this->couverture($request->file('couverture')->getRealPath(), $f->slug);
        }
        $f->save();

        return redirect()->route('admin.academie')->with('success', 'Formation enregistrée.');
    }

    public function supprimer(Formation $formation)
    {
        $formation->delete();

        return redirect()->route('admin.academie')->with('success', 'Formation supprimée.');
    }

    /** Recadre au centre en 16:9 et réduit à 1280×720 (JPEG). Rend le chemin public. */
    protected function couverture(string $source, string $slug): string
    {
        $donnees = @file_get_contents($source);
        $img = $donnees !== false ? @imagecreatefromstring($donnees) : false;
        if (! $img) {
            abort(422, 'Image illisible.');
        }
        [$l, $h] = [imagesx($img), imagesy($img)];
        $ratio = 16 / 9;
        if ($l / $h > $ratio) { $cl = (int) round($h * $ratio); $ch = $h; $x = (int) (($l - $cl) / 2); $y = 0; }
        else { $cl = $l; $ch = (int) round($l / $ratio); $x = 0; $y = (int) (($h - $ch) / 2); }
        $sortie = imagecreatetruecolor(1280, 720);
        imagecopyresampled($sortie, $img, 0, 0, $x, $y, 1280, 720, $cl, $ch);
        $dossier = public_path('images/academie/couvertures');
        if (! is_dir($dossier)) { mkdir($dossier, 0775, true); }
        $nom = $slug.'-'.time().'.jpg';
        imagejpeg($sortie, $dossier.'/'.$nom, 86);
        imagedestroy($img); imagedestroy($sortie);

        return 'images/academie/couvertures/'.$nom;
    }
}
