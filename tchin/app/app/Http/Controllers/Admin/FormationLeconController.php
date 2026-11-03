<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Formation;
use App\Models\FormationLecon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Wintg Académie v2 (24 oct. 2026) : les leçons d'une formation, et l'envoi des images et vidéos des blocs.
 * Les fichiers vont dans public_html/academie/medias/{slug de la formation}/.
 */
class FormationLeconController extends Controller
{
    public function index(Formation $formation)
    {
        return view('admin.academie-lecons', ['f' => $formation, 'lecons' => $formation->lecons()->get()]);
    }

    public function enregistrer(Request $request, Formation $formation, ?FormationLecon $lecon = null)
    {
        $data = $request->validate([
            'titre' => 'required|string|max:160',
            'duree' => 'nullable|string|max:40',
            'blocs' => 'nullable|string|max:500000',
        ]);
        $blocs = json_decode((string) ($data['blocs'] ?? '[]'), true);
        $blocs = is_array($blocs) ? array_values(array_filter(array_map([$this, 'nettoyer'], $blocs))) : [];

        $l = $lecon ?? new FormationLecon(['formation_id' => $formation->id, 'ordre' => (int) $formation->lecons()->max('ordre') + 1]);
        $l->fill(['titre' => $data['titre'], 'duree' => $data['duree'] ?? null, 'blocs' => $blocs]);
        $l->formation_id = $formation->id;
        $l->save();

        return redirect()->route('admin.academie.lecons', $formation)->with('success', 'Leçon enregistrée.');
    }

    public function supprimer(Formation $formation, FormationLecon $lecon)
    {
        abort_unless($lecon->formation_id === $formation->id, 404);
        $lecon->delete();

        return redirect()->route('admin.academie.lecons', $formation)->with('success', 'Leçon supprimée.');
    }

    public function deplacer(Request $request, Formation $formation, FormationLecon $lecon)
    {
        abort_unless($lecon->formation_id === $formation->id, 404);
        $liste = $formation->lecons()->get()->values();
        $i = $liste->search(fn ($x) => $x->id === $lecon->id);
        $j = $request->input('sens') === 'haut' ? $i - 1 : $i + 1;
        if ($j >= 0 && $j < $liste->count()) {
            $autre = $liste[$j];
            [$a, $b] = [$lecon->ordre, $autre->ordre];
            if ($a === $b) { $b = $a + ($j > $i ? 1 : -1); }
            $lecon->update(['ordre' => $b]);
            $autre->update(['ordre' => $a]);
        }

        return redirect()->route('admin.academie.lecons', $formation);
    }

    /** Envoi d'une image ou d'une vidéo pour un bloc : rend le chemin public. */
    public function media(Request $request, Formation $formation)
    {
        $request->validate(['fichier' => 'required|file|max:204800|mimes:jpg,jpeg,png,webp,gif,mp4,webm,mov']);
        $f = $request->file('fichier');
        $dossier = 'academie/medias/'.$formation->slug;
        $cible = base_path('../public_html/'.$dossier);
        if (! is_dir($cible)) { mkdir($cible, 0775, true); }
        $nom = Str::slug(pathinfo($f->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'fichier';
        $nom = $nom.'-'.Str::lower(Str::random(6)).'.'.strtolower($f->getClientOriginalExtension());
        $f->move($cible, $nom);

        return response()->json(['ok' => true, 'chemin' => $dossier.'/'.$nom, 'url' => FormationLecon::url($dossier.'/'.$nom)]);
    }

    /** Garde seulement les champs connus de chaque type de bloc. */
    protected function nettoyer($b): ?array
    {
        if (! is_array($b) || ! isset(FormationLecon::TYPES[$b['type'] ?? ''])) {
            return null;
        }
        $t = $b['type'];
        $s = fn ($k, $max = 20000) => mb_substr(trim((string) ($b[$k] ?? '')), 0, $max);

        return match ($t) {
            'texte', 'astuce' => ['type' => $t, 'texte' => $s('texte')],
            'image' => ['type' => $t, 'chemin' => $s('chemin', 300), 'legende' => $s('legende', 300)],
            'video' => ['type' => $t, 'chemin' => $s('chemin', 300), 'affiche' => $s('affiche', 300), 'legende' => $s('legende', 300)],
            'quiz' => [
                'type' => $t, 'question' => $s('question', 500),
                'choix' => array_values(array_filter(array_map(fn ($c) => mb_substr(trim((string) $c), 0, 300), (array) ($b['choix'] ?? [])), fn ($c) => $c !== '')),
                'bonne' => (int) ($b['bonne'] ?? 0), 'explication' => $s('explication', 1000),
            ],
        };
    }
}
