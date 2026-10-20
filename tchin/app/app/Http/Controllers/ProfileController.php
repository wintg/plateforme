<?php

namespace App\Http\Controllers;

use App\Support\AvatarsDefaut;
use App\Support\NomUtilisateur;
use App\Support\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Le profil du marchand : sa photo (envoyée ou choisie parmi celles de
 * l'administration), son nom d'utilisateur — son Tchin ID —, son pays, son
 * numéro WhatsApp et son sexe. Tout y reste modifiable ; ce que la vérification
 * d'identité fige vivra dans l'onglet KYC.
 */
class ProfileController extends Controller
{
    public function show()
    {
        return view('pages.profil');
    }

    /**
     * Les informations de l'onglet Profil. L'e-mail n'y est pas : il ne se
     * change pas. Un seul numéro est demandé, le WhatsApp ; il remplit aussi
     * le numéro de contact (`phone`), que le reste du site lit.
     */
    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['username' => NomUtilisateur::normaliser($request->input('username'))]);
        // Les pays où Tchin travaille, et le sien s'il n'en fait plus partie.
        $pays = implode(',', \App\Support\Pays::codesPour($user));

        $data = $request->validate([
            'username' => NomUtilisateur::regles($user->id),
            'country'  => 'required|string|size:2|in:'.$pays,
            // Un seul numéro, le WhatsApp : il sert aussi de numéro de contact.
            'phone'    => 'required|string|max:30',
            'sexe'     => 'nullable|in:homme,femme',
        ], NomUtilisateur::messages() + [
            'country.required' => 'Choisissez votre pays.',
            'phone.required'   => 'Indiquez votre numéro WhatsApp.',
        ]);

        // Un numéro réduit à son indicatif (« +228 ») n'est pas un numéro : il
        // en faut au moins six chiffres après l'indicatif, espaces ignorés.
        $numero = fn ($v) => strlen(preg_replace('/\D/', '', preg_replace('/^\s*\+\d{1,4}/', '', (string) $v))) >= 6
            ? trim((string) $v) : null;
        if (! $numero($data['phone'])) {
            return back()->withInput()->withErrors(['phone' => 'Indiquez votre numéro WhatsApp.']);
        }

        $user->forceFill([
            'username' => $data['username'],
            'country'  => $data['country'],
            'phone'    => $numero($data['phone']),
            'whatsapp' => $numero($data['phone']),
            'sexe'     => $data['sexe'] ?? null,
        ])->save();

        return back()->with('ok', 'Profil enregistré.');
    }

    /**
     * La photo envoyée depuis la galerie. Le navigateur la réduit avant
     * l'envoi ; on la retravaille ici quand même (carré 320 px, WebP).
     */
    public function photo(Request $request)
    {
        $request->validate(
            ['photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240'],
            [
                'photo.required' => 'Choisissez une photo.',
                'photo.image'    => 'Ce fichier n’est pas une image.',
                'photo.mimes'    => 'Envoyez une photo JPG, PNG ou WebP.',
                'photo.max'      => 'Cette photo dépasse 10 Mo.',
            ],
        );

        $fichier = $request->file('photo');
        $binaire = Photo::carre($fichier->getRealPath(), $fichier->getMimeType());
        if (! $binaire) {
            return back()->withErrors(['photo' => 'Cette photo n’a pas pu être lue. Essayez une image JPG ou PNG.']);
        }

        $user = $request->user();
        // Un nom neuf à chaque envoi : aucun cache ne ressert l'ancienne photo.
        $chemin = 'avatars/'.$user->id.'-'.Str::lower(Str::random(10)).'.webp';
        Storage::disk('public')->put($chemin, $binaire);

        $this->remplacer($user, $chemin);

        return back()->with('ok', 'Photo de profil mise à jour.');
    }

    /** Une des sept photos proposées par l'administration. */
    public function choisirAvatar(Request $request)
    {
        $data = $request->validate(['n' => 'required|integer|min:1|max:'.AvatarsDefaut::NOMBRE]);

        if (! AvatarsDefaut::chemin((int) $data['n'])) {
            return back()->withErrors(['photo' => 'Cette photo n’est plus proposée.']);
        }

        $this->remplacer($request->user(), AvatarsDefaut::PREFIXE.(int) $data['n']);

        return back()->with('ok', 'Photo de profil mise à jour.');
    }

    public function retirerPhoto(Request $request)
    {
        $this->remplacer($request->user(), null);

        return back()->with('ok', 'Photo de profil retirée.');
    }

    /**
     * Pose la nouvelle photo et efface l'ancienne du disque — seulement si
     * c'était un envoi du marchand : une photo par défaut appartient à tous.
     */
    private function remplacer($user, ?string $avatar): void
    {
        $ancienne = $user->avatar;
        $user->forceFill(['avatar' => $avatar])->save();

        if ($ancienne !== $avatar && AvatarsDefaut::estUnEnvoi($ancienne)) {
            Storage::disk('public')->delete($ancienne);
        }
    }
}
