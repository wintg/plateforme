<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Banniere;
use App\Support\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Les bannières des partenaires, sous la carte de solde de l'accueil : on en
 * dépose plusieurs, elles défilent une à une dans l'ordre choisi ici. Chaque
 * image est recadrée au centre à 1600 × 400 (rapport 4:1), en WebP.
 */
class BannieresController extends Controller
{
    public function index()
    {
        return view('admin.bannieres', [
            'bannieres' => Banniere::orderBy('ordre')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'titre' => 'nullable|string|max:120',
            'lien'  => 'nullable|string|max:500',
        ], $this->messages());
        $lien = $this->lien($data['lien'] ?? null);
        if ($lien === false) {
            return back()->withInput()->withErrors(['lien' => 'Ce lien n’est pas une adresse web. Exemple : ecard.crezzuss.com ou https://ecard.crezzuss.com']);
        }

        $fichier = $request->file('image');
        $binaire = Photo::banniere($fichier->getRealPath(), $fichier->getMimeType(), Banniere::LARGEUR, Banniere::HAUTEUR);
        if (! $binaire) {
            return back()->withErrors(['image' => 'Cette image n’a pas pu être lue.']);
        }

        $chemin = 'bannieres/'.now()->format('Ymd').'-'.Str::lower(Str::random(10)).'.webp';
        Storage::disk('public')->put($chemin, $binaire);

        $banniere = Banniere::create([
            'image' => $chemin,
            'titre' => $data['titre'] ?? null,
            'lien'  => $lien,
            'ordre' => (int) Banniere::max('ordre') + 1,
        ]);
        AdminAuditLog::record('banniere.ajout', $banniere);

        return back()->with('ok', 'Bannière ajoutée. Elle s’affiche dès maintenant sur l’accueil.');
    }

    /** Le titre et le lien. */
    public function update(Request $request, Banniere $banniere)
    {
        $data = $request->validate([
            'titre' => 'nullable|string|max:120',
            'lien'  => 'nullable|string|max:500',
        ], $this->messages());
        $lien = $this->lien($data['lien'] ?? null);
        if ($lien === false) {
            return back()->withErrors(['lien' => 'Ce lien n’est pas une adresse web. Exemple : ecard.crezzuss.com ou https://ecard.crezzuss.com']);
        }

        $banniere->update(['titre' => $data['titre'] ?? null, 'lien' => $lien]);

        return back()->with('ok', 'Bannière enregistrée.');
    }

    /** Afficher ou retirer de l'accueil, sans la supprimer. */
    public function basculer(Banniere $banniere)
    {
        $banniere->update(['actif' => ! $banniere->actif]);
        AdminAuditLog::record($banniere->actif ? 'banniere.affichee' : 'banniere.masquee', $banniere);

        return back()->with('ok', $banniere->actif ? 'Bannière affichée.' : 'Bannière masquée.');
    }

    /** Monter ou descendre d'un cran dans l'ordre de défilement. */
    public function deplacer(Request $request, Banniere $banniere)
    {
        $sens = $request->validate(['sens' => 'required|in:haut,bas'])['sens'];
        $liste = Banniere::orderBy('ordre')->orderBy('id')->get()->values();
        $i = $liste->search(fn ($b) => $b->id === $banniere->id);
        $j = $sens === 'haut' ? $i - 1 : $i + 1;

        if ($i !== false && isset($liste[$j])) {
            [$liste[$i], $liste[$j]] = [$liste[$j], $liste[$i]];
            foreach ($liste as $rang => $b) {
                if ($b->ordre !== $rang) {
                    $b->update(['ordre' => $rang]);
                }
            }
        }

        return back();
    }

    public function destroy(Banniere $banniere)
    {
        Storage::disk('public')->delete($banniere->image);
        AdminAuditLog::record('banniere.suppression', $banniere);
        $banniere->delete();

        return back()->with('ok', 'Bannière supprimée.');
    }

    /**
     * Le lien tel que l'admin l'a tapé, rendu utilisable : « ecard.crezzuss.com »
     * devient « https://ecard.crezzuss.com », une faute de frappe sur le début
     * (« htpps:// », « htps:/ », « https:ecard… ») est corrigée, « /page » reste
     * une page de Tchin. Null si vide ; false si ce n'est pas une adresse web
     * (javascript:, mailto:, texte sans point…).
     */
    private function lien(?string $brut): string|false|null
    {
        $l = trim((string) $brut);
        if ($l === '') {
            return null;
        }
        if (str_starts_with($l, '/') && ! str_starts_with($l, '//')) {
            return $l;
        }
        // Un début fait seulement de h, t, p, s suivi de « : » ou de « / » : c'est http(s) mal tapé.
        if (preg_match('#^([htps]{3,6})\s*(?::/*|/+)#i', $l, $m)) {
            $l = (stripos($m[1], 's') !== false ? 'https' : 'http').'://'.ltrim(substr($l, strlen($m[0])), '/');
        } elseif (! preg_match('#^[a-z][a-z0-9+.-]*:#i', $l)) {
            $l = 'https://'.ltrim($l, '/');
        }
        $morceaux = parse_url($l);
        $ok = filter_var($l, FILTER_VALIDATE_URL)
            && in_array(strtolower($morceaux['scheme'] ?? ''), ['http', 'https'], true)
            && str_contains($morceaux['host'] ?? '', '.');

        return $ok ? $l : false;
    }

    private function messages(): array
    {
        return [
            'image.required' => 'Choisissez une image.',
            'image.image'    => 'Ce fichier n’est pas une image.',
            'image.mimes'    => 'L’image doit être en JPG, PNG ou WebP.',
            'image.max'      => 'Cette image dépasse 5 Mo.',
        ];
    }
}
