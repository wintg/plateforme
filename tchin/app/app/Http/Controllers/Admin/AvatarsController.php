<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Setting;
use App\Support\AvatarsDefaut;
use App\Support\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Les sept photos de profil proposées aux marchands (Profil, bouton appareil
 * photo). Une case = une photo : on la remplit, on la remplace, on la vide.
 * Les marchands qui l'ont choisie suivent automatiquement (App\Support\AvatarsDefaut).
 */
class AvatarsController extends Controller
{
    public function edit()
    {
        $cases = [];
        for ($n = 1; $n <= AvatarsDefaut::NOMBRE; $n++) {
            $cases[$n] = [
                'url'   => AvatarsDefaut::url($n),
                'choix' => \App\Models\User::where('avatar', AvatarsDefaut::PREFIXE.$n)->count(),
            ];
        }

        return view('admin.avatars', ['cases' => $cases]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'n'     => 'required|integer|min:1|max:'.AvatarsDefaut::NOMBRE,
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'photo.required' => 'Choisissez une image.',
            'photo.image'    => 'Ce fichier n’est pas une image.',
            'photo.max'      => 'Cette image dépasse 5 Mo.',
        ]);

        $fichier = $request->file('photo');
        $binaire = Photo::carre($fichier->getRealPath(), $fichier->getMimeType(), 400);
        if (! $binaire) {
            return back()->withErrors(['photo' => 'Cette image n’a pas pu être lue.']);
        }

        $n = (int) $data['n'];
        $chemin = 'avatars-defaut/'.$n.'-'.Str::lower(Str::random(8)).'.webp';
        Storage::disk('public')->put($chemin, $binaire);

        $ancien = AvatarsDefaut::chemin($n);
        Setting::put(AvatarsDefaut::cle($n), $chemin);
        if ($ancien) {
            Storage::disk('public')->delete($ancien);
        }

        AdminAuditLog::record('avatar.defaut', null, ['case' => $n]);

        return back()->with('ok', 'Photo '.$n.' enregistrée.');
    }

    /** Vider une case : les marchands qui l'avaient choisie reviennent au logo Tchin. */
    public function destroy(Request $request)
    {
        $n = (int) $request->validate(['n' => 'required|integer|min:1|max:'.AvatarsDefaut::NOMBRE])['n'];

        if ($ancien = AvatarsDefaut::chemin($n)) {
            Setting::put(AvatarsDefaut::cle($n), null);
            Storage::disk('public')->delete($ancien);
        }

        return back()->with('ok', 'Case '.$n.' vidée.');
    }
}
