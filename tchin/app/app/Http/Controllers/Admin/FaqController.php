<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Les questions de la page FAQ : ajouter, modifier, déplacer, supprimer.
 */
class FaqController extends Controller
{
    public static function regles(): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'reponse'  => ['required', 'string', 'max:2000'],
        ];
    }

    public static function messages(): array
    {
        return [
            'question.required' => 'Écrivez la question.',
            'question.max'      => 'La question ne doit pas dépasser 255 caractères.',
            'reponse.required'  => 'Écrivez la réponse.',
            'reponse.max'       => 'La réponse ne doit pas dépasser 2 000 caractères.',
        ];
    }

    public function index()
    {
        return view('admin.faq', ['faqs' => Faq::ordonnees()->get()]);
    }

    public function store(Request $request)
    {
        $donnees = $request->validate(self::regles(), self::messages());

        Faq::create($donnees + ['position' => (int) Faq::max('position') + 1]);

        return back()->with('ok', 'Question ajoutée en fin de liste.');
    }

    public function update(Request $request, Faq $faq)
    {
        $faq->update($request->validate(self::regles(), self::messages()));

        return back()->with('ok', 'Question enregistrée.');
    }

    /**
     * Monter ou descendre d'un cran.
     *
     * Toute la liste est renumérotée dans son ordre affiché : deux questions
     * ne peuvent jamais partager une position, et un échange ne dépend plus
     * de trous ou de doublons laissés par le passé.
     */
    public function move(Request $request, Faq $faq)
    {
        $ordre = Faq::ordonnees()->get()->values()->all();
        $i = array_search($faq->id, array_map(fn ($f) => $f->id, $ordre), true);

        if ($i === false) {
            return back();
        }

        $j = $request->input('sens') === 'haut' ? $i - 1 : $i + 1;

        if (! isset($ordre[$j])) {
            return back();
        }

        [$ordre[$i], $ordre[$j]] = [$ordre[$j], $ordre[$i]];

        DB::transaction(function () use ($ordre) {
            foreach (array_values($ordre) as $position => $f) {
                if ($f->position !== $position) {
                    $f->update(['position' => $position]);
                }
            }
        });

        return back()->with('ok', 'Ordre enregistré.');
    }

    public function destroy(Request $request, Faq $faq)
    {
        $faq->delete();

        return back()->with('ok', 'Question supprimée.');
    }
}
