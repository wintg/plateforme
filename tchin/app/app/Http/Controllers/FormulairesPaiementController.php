<?php

namespace App\Http\Controllers;

use App\Models\PaymentLink;
use App\Models\ReponseFormulaire;
use App\Support\FormulairePaiement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Les formulaires de paiement (18 oct. 2026) : l'éditeur (créer, modifier), les réponses du
 * marchand (liste + CSV), et l'envoi des réponses par le client avant de payer.
 */
class FormulairesPaiementController extends Controller
{
    public function creer(Request $request)
    {
        abort_unless(($request->user()->kyc_status ?? 'none') === 'approved', 403, 'Compte non vérifié.');

        return view('pages.formulaire-editeur', ['lien' => null, 'donnees' => [
            'token' => '', 'title' => '', 'description' => '', 'amount' => '', 'payment_methods' => 'momo', 'env' => 'sandbox',
            'logo' => null, 'questions' => FormulairePaiement::depart(),
        ]]);
    }

    public function editer(Request $request, PaymentLink $link)
    {
        abort_unless($link->user_id === $request->user()->id && $link->kind === 'formulaire', 404);

        return view('pages.formulaire-editeur', ['lien' => $link, 'donnees' => [
            'token' => $link->token, 'title' => $link->title, 'description' => (string) $link->description, 'amount' => (int) $link->amount,
            'payment_methods' => $link->payment_methods ?: 'momo', 'env' => $link->env, 'logo' => $link->logoUrl(),
            'questions' => $link->formulaire ?: [],
        ]]);
    }

    public function enregistrer(Request $request)
    {
        $u = $request->user();
        abort_unless(($u->kyc_status ?? 'none') === 'approved', 403, 'Compte non vérifié.');
        $data = $request->validate([
            'token'           => 'nullable|string|max:16',
            'title'           => 'required|string|max:80',
            'description'     => 'nullable|string|max:255',
            'amount'          => 'required|integer|min:100|max:100000000', // un formulaire a toujours un prix fixe
            'payment_methods' => 'required|in:momo,crypto,both',
            'env'             => 'required|in:sandbox,live',
            'logo'            => 'nullable|image|max:2048',
            'questions'       => 'required|string|max:200000',
        ]);
        $questions = FormulairePaiement::nettoyer($data['questions']);
        if (! collect($questions)->where('type', '!=', 'texte')->count()) {
            return back()->withErrors(['formulaire' => 'Ajoutez au moins une question.'])->withInput();
        }

        $link = $data['token'] ? $u->paymentLinks()->where('token', $data['token'])->where('kind', 'formulaire')->firstOrFail() : null;
        if (! $link) {
            do {
                $token = Str::lower(Str::random(10));
            } while (PaymentLink::where('token', $token)->exists());
            $link = $u->paymentLinks()->make(['token' => $token, 'kind' => 'formulaire', 'active' => true, 'fees_on_customer' => true]);
        }
        if ($request->hasFile('logo')) {
            if ($link->logo) {
                Storage::disk('public')->delete($link->logo);
            }
            $link->logo = $request->file('logo')->store('payment-logos', 'public');
        }
        $link->fill([
            'title' => $data['title'], 'description' => $data['description'] ?? null, 'is_fixed' => true, 'amount' => (int) $data['amount'],
            'payment_methods' => $data['payment_methods'], 'env' => $data['env'], 'formulaire' => $questions,
        ])->save();

        return redirect()->route('links')->with('ok', $data['token'] ? 'Formulaire enregistré.' : 'Formulaire créé.')
            ->with('created_url', $data['token'] ? null : $link->url())->with('created_title', $link->title);
    }

    /** Les réponses d'un formulaire, avec l'état de leur paiement. */
    public function reponses(Request $request, PaymentLink $link)
    {
        abort_unless($link->user_id === $request->user()->id && $link->kind === 'formulaire', 404);
        $reponses = ReponseFormulaire::where('payment_link_id', $link->id)->latest()->paginate(30);

        return view('pages.formulaire-reponses', ['lien' => $link, 'reponses' => $reponses]);
    }

    public function csv(Request $request, PaymentLink $link)
    {
        abort_unless($link->user_id === $request->user()->id && $link->kind === 'formulaire', 404);
        $questions = collect($link->formulaire ?: [])->where('type', '!=', 'texte')->values();
        $nom = 'reponses-'.Str::slug($link->title).'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($link, $questions) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, array_merge(['Date', 'Paiement'], $questions->pluck('label')->all()), ';');
            ReponseFormulaire::where('payment_link_id', $link->id)->orderBy('id')->chunk(500, function ($lot) use ($f, $questions) {
                foreach ($lot as $r) {
                    $ligne = [$r->created_at->fuseau()->format('d/m/Y H:i'), ['paye' => 'Payé', 'en_attente' => 'En attente', 'echoue' => 'Échoué', 'sans_paiement' => 'Non payé'][$r->statut()]];
                    foreach ($questions as $q) {
                        $v = $r->reponses[$q['id']] ?? '';
                        $ligne[] = is_array($v) ? implode(' · ', $v) : $v;
                    }
                    fputcsv($f, $ligne, ';');
                }
            });
            fclose($f);
        }, $nom, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** L'export Excel (19 oct. 2026) : les accents passent partout, contrairement au CSV. */
    public function excel(Request $request, PaymentLink $link)
    {
        abort_unless($link->user_id === $request->user()->id && $link->kind === 'formulaire', 404);
        $questions = collect($link->formulaire ?: [])->where('type', '!=', 'texte')->values();
        $lignes = [array_merge(['Date', 'Paiement', 'E-mail'], $questions->pluck('label')->all())];
        ReponseFormulaire::where('payment_link_id', $link->id)->orderBy('id')->chunk(500, function ($lot) use (&$lignes, $questions) {
            foreach ($lot as $r) {
                $ligne = [$r->created_at->fuseau()->format('d/m/Y H:i'), ['paye' => 'Payé', 'en_attente' => 'En attente', 'echoue' => 'Échoué', 'sans_paiement' => 'Non payé'][$r->statut()], (string) $r->email];
                foreach ($questions as $q) {
                    $v = $r->reponses[$q['id']] ?? '';
                    $ligne[] = is_array($v) ? implode(' · ', $v) : $v;
                }
                $lignes[] = $ligne;
            }
        });
        $nom = 'reponses-'.Str::slug($link->title).'-'.now()->format('Y-m-d').'.xlsx';

        return response(\App\Support\ExcelSimple::contenu($lignes), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$nom.'"',
        ]);
    }

    /** Supprimer une réponse (et ses fichiers joints). */
    public function supprimer(Request $request, PaymentLink $link, ReponseFormulaire $reponse)
    {
        abort_unless($link->user_id === $request->user()->id && $reponse->payment_link_id === $link->id, 404);
        foreach (($reponse->reponses['__fichiers'] ?? []) as $f) {
            Storage::disk('local')->delete($f['chemin'] ?? '');
        }
        $reponse->delete();

        return back()->with('ok', 'Réponse supprimée.');
    }

    /** Relancer le client qui n'a pas payé : l'e-mail « Il ne manque que le paiement » (une fois par 12 h). */
    public function relancer(Request $request, PaymentLink $link, ReponseFormulaire $reponse)
    {
        abort_unless($link->user_id === $request->user()->id && $reponse->payment_link_id === $link->id, 404);
        if (! $reponse->email) {
            return back()->with('ok', 'Pas d’e-mail dans cette réponse : impossible de relancer.');
        }
        if ($reponse->statut() === 'paye') {
            return back()->with('ok', 'Cette réponse est déjà payée.');
        }
        if ($reponse->relance_le && $reponse->relance_le->gt(now()->subHours(12))) {
            return back()->with('ok', 'Déjà relancé il y a moins de 12 h.');
        }
        $ok = \App\Services\Relances::envoyer($link, $reponse->email, $reponse->statut() === 'echoue' ? 'echec' : 'abandon', $reponse->jeton);
        $reponse->forceFill(['relance_le' => now()])->save();

        return back()->with('ok', $ok ? 'Relance envoyée à '.$reponse->email.'.' : 'L’e-mail n’a pas pu partir. Réessayez plus tard.');
    }

    /* ---------- Le client ---------- */

    public function repondre(Request $request, PaymentLink $link)
    {
        abort_unless($link->active && $link->kind === 'formulaire', 404);
        [$erreurs, $propres] = FormulairePaiement::verifier($link->formulaire ?: [], (array) $request->input('reponses', []), $link->id);
        if ($erreurs) {
            return response()->json(['ok' => false, 'erreurs' => $erreurs, 'message' => 'Vérifiez les réponses en rouge.'], 422);
        }
        // Le même client qui renvoie (retour arrière, double clic) : on met à jour sa réponse non payée.
        $jeton = (string) $request->input('jeton', '');
        $r = Str::isUuid($jeton) ? ReponseFormulaire::where('payment_link_id', $link->id)->where('jeton', $jeton)->first() : null;
        if ($r && $r->statut() !== 'paye') {
            $r->update(['reponses' => $propres, 'email' => FormulairePaiement::email($link->formulaire ?: [], $propres)]);
        } else {
            $r = ReponseFormulaire::create([
                'payment_link_id' => $link->id, 'jeton' => (string) Str::uuid(), 'reponses' => $propres,
                'email' => FormulairePaiement::email($link->formulaire ?: [], $propres),
            ]);
        }

        return response()->json(['ok' => true, 'jeton' => $r->jeton]);
    }

    /** Encaissement (19 oct. 2026) : l'e-mail tapé par le client, gardé pour le relancer s'il ne paie pas. */
    public function contact(Request $request, PaymentLink $link)
    {
        // Aussi les paiements par l'API ouverts avec le kit tchin-pay.js (19 oct. 2026).
        abort_unless($link->active, 404);
        $data = $request->validate(['email' => 'required|email|max:120', 'jeton' => 'nullable|uuid']);
        $email = mb_strtolower($data['email']);
        $r = ! empty($data['jeton']) ? ReponseFormulaire::where('payment_link_id', $link->id)->where('jeton', $data['jeton'])->first() : null;
        if ($r && $r->statut() !== 'paye') {
            $r->forceFill(['email' => $email, 'relance_le' => null])->save();
        } elseif ($link->kind === 'formulaire') {
            // Un formulaire : l'e-mail va sur la réponse déjà envoyée, jamais sur une réponse vide.
            return response()->json(['ok' => false], 422);
        } else {
            $r = ReponseFormulaire::create(['payment_link_id' => $link->id, 'jeton' => (string) Str::uuid(), 'reponses' => [], 'email' => $email]);
        }

        return response()->json(['ok' => true, 'jeton' => $r->jeton]);
    }

    /** Un fichier joint par le client (question « Fichier à joindre ») : gardé, un jeton en retour. */
    public function fichier(Request $request, PaymentLink $link)
    {
        abort_unless($link->active && $link->kind === 'formulaire', 404);
        $q = collect($link->formulaire ?: [])->firstWhere('id', (string) $request->input('question'));
        if (! $q || $q['type'] !== 'fichier') {
            return response()->json(['ok' => false, 'message' => 'Question inconnue.'], 422);
        }
        [, $ext, $ko] = FormulairePaiement::FICHIERS[$q['accepte'] ?? 'tout'];
        $v = \Illuminate\Support\Facades\Validator::make($request->all(), ['fichier' => 'required|file|max:'.$ko.'|mimes:'.$ext], [
            'fichier.mimes' => 'Ce type de fichier n’est pas accepté ('.str_replace(',', ', ', $ext).').',
            'fichier.max' => 'Fichier trop lourd (10 Mo au plus).',
        ]);
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }

        return response()->json(['ok' => true, 'jeton' => FormulairePaiement::garderFichier($link, $q['id'], $request->file('fichier')), 'nom' => $request->file('fichier')->getClientOriginalName()]);
    }

    /** Le marchand télécharge un fichier joint à une réponse. */
    public function telecharger(Request $request, PaymentLink $link, ReponseFormulaire $reponse, string $question)
    {
        abort_unless($link->user_id === $request->user()->id && $reponse->payment_link_id === $link->id, 404);
        $f = ($reponse->reponses['__fichiers'] ?? [])[$question] ?? null;
        abort_unless($f && \Illuminate\Support\Facades\Storage::disk('local')->exists($f['chemin']), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->download($f['chemin'], $f['nom']);
    }

    /** Relier une réponse à son paiement (appelé par PaymentLinkController). */
    public static function relier(PaymentLink $link, ?string $jeton, ?string $providerToken = null, ?string $cryptoJeton = null): void
    {
        if (! $jeton || ! Str::isUuid($jeton)) {
            return;
        }
        ReponseFormulaire::where('payment_link_id', $link->id)->where('jeton', $jeton)->update(array_filter([
            'provider_token' => $providerToken, 'paiement_crypto_jeton' => $cryptoJeton,
        ]));
    }

    /** Une réponse valable pour ce formulaire (exigée avant de payer). */
    public static function reponseValide(PaymentLink $link, ?string $jeton): bool
    {
        return $jeton && Str::isUuid($jeton) && ReponseFormulaire::where('payment_link_id', $link->id)->where('jeton', $jeton)->exists();
    }
}
