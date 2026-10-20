<?php

namespace App\Http\Controllers;

use App\Jobs\EnvoyerPush;
use App\Models\AbonnementPush;
use App\Services\WebPush;
use App\Support\Preferences;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * La page des notifications. L'ouvrir les marque toutes comme vues : la bulle
 * de la cloche disparaît, mais la page garde, le temps de cette visite, un
 * point sur celles qui étaient nouvelles.
 *
 * Sur la page, chaque notification a deux boutons ronds : la supprimer, couper
 * son type (ou le rallumer s'il était coupé). Sur ordinateur large, c'est cette
 * même page, en version téléphone, que montre l'écran de droite
 * (components/colonne-ecran). Ici aussi, les appareils s'abonnent aux
 * notifications push (Paramètres).
 */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $avis = $user->notifications()->simplePaginate(30);
        $nouvelles = $avis->getCollection()->whereNull('read_at')->pluck('id')->all();

        $user->unreadNotifications()->update(['read_at' => now()]);

        // Le panneau de droite (ordinateur, components/panneau-notifications) : la
        // même liste, sans la page autour.
        if ($request->boolean('panneau')) {
            return view('pages._avis-panneau', ['avis' => $avis, 'nouvelles' => $nouvelles]);
        }

        return view('pages.notifications', ['avis' => $avis, 'nouvelles' => $nouvelles]);
    }

    /**
     * L'avis en direct (27 sept. 2026) : ce qui vient d'arriver, pour la page
     * ouverte (components/avis-direct, relu toutes les 5 s) — l'argent reçu d'un
     * autre compte Tchin, montré en haut de l'écran tout de suite. Rien n'est
     * marqué comme lu : la cloche le garde.
     */
    public function direct(Request $request)
    {
        $maintenant = now();
        try {
            $depuis = \Illuminate\Support\Carbon::parse((string) $request->query('depuis'))->setTimezone(config('app.timezone'));
        } catch (\Throwable) {
            $depuis = $maintenant->copy();
        }
        // Jamais plus de 10 minutes en arrière (un onglet resté en veille), jamais dans le futur.
        $depuis = $depuis->max($maintenant->copy()->subMinutes(10))->min($maintenant);

        $avis = $request->user()->notifications()->where('created_at', '>=', $depuis)
            ->latest()->limit(10)->get()
            ->filter(fn ($n) => ($n->data['genre'] ?? null) === 'recu')
            ->map(fn ($n) => [
                'id'    => $n->id,
                'titre' => (string) ($n->data['titre'] ?? ''),
                'texte' => (string) ($n->data['texte'] ?? ''),
                'image' => $n->data['image'] ?? null,
            ])->values();

        return response()->json(['at' => $maintenant->toIso8601String(), 'avis' => $avis]);
    }

    /** Glissée vers la gauche : elle disparaît. */
    public function supprimer(Request $request, string $id)
    {
        $request->user()->notifications()->whereKey($id)->delete();

        return response()->json(['ok' => true]);
    }

    /** Glissée vers la droite : ce type n'arrive plus (ni ici, ni en push, ni par e-mail). */
    public function couper(Request $request)
    {
        $data = $request->validate(['type' => 'required|string|in:'.implode(',', array_keys(Preferences::TYPES))]);
        $user = $request->user();

        $types = array_values(array_diff(Preferences::choisis($user->notif_types), [$data['type']]));
        $user->forceFill(['notif_types' => $types])->save();

        return response()->json(['ok' => true, 'nom' => Preferences::TYPES[$data['type']]]);
    }

    /** Glissée vers la droite sur une carte « Coupé » : ce type arrive de nouveau. */
    public function rallumer(Request $request)
    {
        $data = $request->validate(['type' => 'required|string|in:'.implode(',', array_keys(Preferences::TYPES))]);
        $user = $request->user();

        $types = array_values(array_unique(array_merge(Preferences::choisis($user->notif_types), [$data['type']])));
        // Tout coché : on revient à « tout », comme dans Paramètres.
        $tous = count(array_diff(array_keys(Preferences::TYPES), $types)) === 0;
        $user->forceFill(['notif_types' => $tous ? null : $types])->save();

        return response()->json(['ok' => true, 'nom' => Preferences::TYPES[$data['type']]]);
    }

    /** Un navigateur s'abonne (ou se ré-abonne) aux notifications push de ce compte. */
    public function abonner(Request $request)
    {
        $data = $request->validate([
            'endpoint'    => 'required|string|max:1000',
            'keys.p256dh' => 'required|string|max:120',
            'keys.auth'   => 'required|string|max:40',
        ]);
        if (! WebPush::serviceAccepte($data['endpoint'])) {
            return response()->json(['ok' => false, 'message' => 'Service de notification inconnu.'], 422);
        }

        // Même navigateur, autre compte connecté : l'abonnement change de main.
        AbonnementPush::updateOrCreate(
            ['empreinte' => AbonnementPush::empreinte($data['endpoint'])],
            [
                'user_id'  => $request->user()->id,
                'endpoint' => $data['endpoint'],
                'p256dh'   => $data['keys']['p256dh'],
                'auth'     => $data['keys']['auth'],
                'appareil' => Str::limit((string) $request->userAgent(), 180, ''),
            ],
        );

        return response()->json(['ok' => true]);
    }

    public function desabonner(Request $request)
    {
        $data = $request->validate(['endpoint' => 'required|string|max:1000']);
        AbonnementPush::where('empreinte', AbonnementPush::empreinte($data['endpoint']))
            ->where('user_id', $request->user()->id)->delete();

        return response()->json(['ok' => true]);
    }

    /** « Essayer » (Paramètres) : une notification tout de suite, sur chaque appareil abonné. */
    public function essai(Request $request)
    {
        $user = $request->user();
        if (! AbonnementPush::where('user_id', $user->id)->exists()) {
            return response()->json(['ok' => false, 'message' => 'Aucun appareil n’est encore abonné.'], 422);
        }

        $atteints = (new EnvoyerPush($user->id, [
            'titre' => 'Tchin',
            'texte' => 'Les notifications arrivent bien sur cet appareil.',
            'lien'  => route('notifications'),
            'tag'   => 'essai',
            'icone' => asset('images/notif-icone.png'),
        ], 'high'))->handle();

        return $atteints
            ? response()->json(['ok' => true, 'message' => $atteints > 1 ? 'Notification envoyée à '.$atteints.' appareils.' : 'Notification envoyée.'])
            : response()->json(['ok' => false, 'message' => 'Le service de notification n’a pas répondu. Réessayez.'], 502);
    }
}
