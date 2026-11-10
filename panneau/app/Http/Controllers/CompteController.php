<?php

namespace App\Http\Controllers;

use App\Models\Connexion;
use App\Models\User;
use App\Services\Alerte;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

/**
 * Mon compte, en onglets : Profil (nom, identifiant), Mot de passe, Connexions (historique de ce compte),
 * Sessions ouvertes (les appareils connectés, qu'on peut fermer).
 */
class CompteController extends Controller
{
    public function afficher(Request $request)
    {
        $moi = $request->user();
        $actuelle = $request->session()->getId();
        $limite = now()->subMinutes((int) config('session.lifetime', 120))->timestamp;

        $sessions = DB::table('sessions')->where('user_id', $moi->id)->where('last_activity', '>=', $limite)
            ->orderByDesc('last_activity')->get()
            ->map(fn ($s) => (object) [
                'cle' => self::cle($s->id),
                'actuelle' => hash_equals((string) $s->id, (string) $actuelle),
                'ip' => $s->ip_address,
                'appareil' => (new Connexion(['navigateur' => $s->user_agent]))->appareil(),
                'mobile' => (bool) preg_match('/Android|iPhone|iPad|Mobile/i', (string) $s->user_agent),
                'activite' => Carbon::createFromTimestamp($s->last_activity),
            ]);

        $connexions = Connexion::query()
            ->where(fn ($q) => $q->where('user_id', $moi->id)->orWhereRaw('lower(username_tape) = ?', [mb_strtolower($moi->username)]))
            ->orderByDesc('created_at')->orderByDesc('id')->limit(60)->get();
        $depuis30 = now()->subDays(30);
        $mois = $connexions->filter(fn ($c) => $c->created_at >= $depuis30);

        // L'onglet ouvert : celui du formulaire qui a une erreur, sinon celui demandé après une action
        $erreurs = session('errors')?->getBag('default')->keys() ?? [];
        $onglet = match (true) {
            (bool) array_intersect($erreurs, ['actuel', 'nouveau', 'nouveau_confirmation']) => 'mot-de-passe',
            (bool) array_intersect($erreurs, ['name', 'username', 'confirmation']) => 'profil',
            default => (string) session('onglet', ''),
        };

        return view('compte', [
            'moi' => $moi, 'sessions' => $sessions, 'connexions' => $connexions, 'onglet' => $onglet,
            'reussies' => $mois->where('reussie', true)->count(), 'refusees' => $mois->where('reussie', false)->count(),
        ]);
    }

    /** Nom affiché et identifiant. Changer d'identifiant demande le mot de passe actuel. */
    public function profil(Request $request)
    {
        $moi = $request->user();
        $d = $request->validate([
            'name' => ['nullable', 'string', 'max:60'],
            'username' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
        ], [
            'username.required' => 'Choisissez un identifiant.',
            'username.min' => 'L\'identifiant fait au moins 3 caractères.',
            'username.regex' => 'Lettres, chiffres, point, tiret et tiret bas seulement.',
            'name.max' => 'Le nom fait 60 caractères au plus.',
        ]);
        $nouvel = trim($d['username']);
        $change = mb_strtolower($nouvel) !== mb_strtolower($moi->username) || $nouvel !== $moi->username;

        if ($change) {
            $request->validate(['confirmation' => ['required', 'string', 'current_password']], [
                'confirmation.required' => 'Tapez votre mot de passe pour changer d\'identifiant.',
                'confirmation.current_password' => 'Ce n\'est pas votre mot de passe.',
            ]);
            $autre = User::parIdentifiant($nouvel);
            if ($autre && $autre->id !== $moi->id) {
                return back()->withErrors(['username' => 'Cet identifiant est déjà pris.'])->withInput()->with('onglet', 'profil');
            }
        }

        $ancien = $moi->username;
        $moi->name = trim((string) ($d['name'] ?? '')) ?: null;
        $moi->username = $nouvel;
        $moi->save();

        if ($change) {
            Alerte::envoyer('🪪 Identifiant changé : <b>'.Alerte::e($ancien).'</b> → <b>'.Alerte::e($nouvel).'</b>');
        }

        return back()->with('toast', 'Profil enregistré.')->with('onglet', 'profil');
    }

    public function motDePasse(Request $request)
    {
        $d = $request->validate([
            'actuel' => ['required', 'string', 'current_password'],
            'nouveau' => ['required', 'string', 'confirmed', 'different:actuel', Password::min(8)->letters()->numbers()],
        ], [
            'actuel.required' => 'Tapez votre mot de passe actuel.',
            'actuel.current_password' => 'Ce n\'est pas votre mot de passe actuel.',
            'nouveau.required' => 'Choisissez un nouveau mot de passe.',
            'nouveau.confirmed' => 'Les deux nouveaux mots de passe ne sont pas pareils.',
            'nouveau.different' => 'Le nouveau mot de passe doit être différent de l\'actuel.',
            'nouveau.min' => 'Au moins 8 caractères.',
            'nouveau.letters' => 'Il faut au moins une lettre.',
            'nouveau.numbers' => 'Il faut au moins un chiffre.',
        ]);

        $user = $request->user();
        $user->password = $d['nouveau'];
        $user->mot_de_passe_change_at = now();
        $user->save();

        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();

        Alerte::envoyer('🔑 <b>'.Alerte::e($user->affiche()).'</b> a changé son mot de passe.');

        return back()->with('toast', 'Mot de passe changé. Vos autres sessions sont fermées.')->with('onglet', 'mot-de-passe');
    }

    /** Fermer une session ouverte sur un autre appareil (repérée par une empreinte, jamais par son identifiant). */
    public function fermerSession(Request $request, string $cle)
    {
        $moi = $request->user();
        $actuelle = $request->session()->getId();
        $id = DB::table('sessions')->where('user_id', $moi->id)->pluck('id')
            ->first(fn ($id) => hash_equals(self::cle($id), $cle));
        if (! $id) {
            return back()->with('toast_erreur', 'Cette session est déjà fermée.')->with('onglet', 'sessions');
        }
        if (hash_equals((string) $id, (string) $actuelle)) {
            return back()->with('toast_erreur', 'Pour fermer cette session, utilisez « Se déconnecter ».')->with('onglet', 'sessions');
        }
        DB::table('sessions')->where('id', $id)->delete();

        return back()->with('toast', 'Session fermée.')->with('onglet', 'sessions');
    }

    /** Fermer toutes les autres sessions de ce compte. */
    public function fermerAutres(Request $request)
    {
        $moi = $request->user();
        $n = DB::table('sessions')->where('user_id', $moi->id)->where('id', '!=', $request->session()->getId())->delete();
        if ($n) {
            Alerte::envoyer('🚪 <b>'.Alerte::e($moi->affiche()).'</b> a fermé '.$n.' autre(s) session(s).');
        }

        return back()->with('toast', $n ? $n.' session(s) fermée(s).' : 'Aucune autre session ouverte.')->with('onglet', 'sessions');
    }

    /** Empreinte d'une session pour la page (l'identifiant réel ne quitte jamais le serveur, ni les journaux). */
    private static function cle(string $id): string
    {
        return substr(hash_hmac('sha256', $id, (string) config('app.key')), 0, 24);
    }
}
