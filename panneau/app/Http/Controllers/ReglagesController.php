<?php

namespace App\Http\Controllers;

use App\Models\Connexion;
use App\Services\Alerte;
use App\Support\Reglages;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Réglages du serveur (l'équivalent des réglages d'administration de DirectAdmin, sans revente) : une carte par sujet,
 * chacune s'enregistre seule. Les réglages du serveur passent par wintg-reglages (root), ceux du panneau sont en base.
 */
class ReglagesController extends Controller
{
    public function afficher(string $page = 'general')
    {
        abort_unless(isset(Reglages::PAGES[$page]), 404);
        $etat = Reglages::etat();
        $infos = $etat['infos'] ?? [];
        $derniere = $infos['derniere_sauvegarde'] ?? null;
        if ($derniere && ! empty($derniere['date'])) {
            $derniere['quand'] = Carbon::parse($derniere['date'])->locale('fr')->isoFormat('D MMM [à] HH:mm');
        }
        // « 3.5M » (du -sh) -> « 3,5 Mo »
        if (! empty($derniere['taille']) && preg_match('/^([\d.]+)([KMGT]?)$/', (string) $derniere['taille'], $m)) {
            $derniere['taille'] = str_replace('.', ',', $m[1]).' '.['' => 'o', 'K' => 'Ko', 'M' => 'Mo', 'G' => 'Go', 'T' => 'To'][$m[2]];
        }

        // Essais ratés sur la page de connexion du panneau (dernières 24 h), pour la carte Sécurité
        if ($page === 'securite') {
            $infos['connexions_ratees'] = Connexion::where('reussie', false)->where('created_at', '>=', now()->subDay())->count();
        }

        return view('reglages', [
            'page' => $page,
            'p' => Reglages::PAGES[$page],
            'v' => Reglages::valeurs($etat),
            'etat' => $etat,
            'lu' => $etat ? Carbon::parse($etat['date']) : null,
            'infos' => $infos,
            'derniere' => $derniere,
            'anomalies' => $etat['anomalies'] ?? [],
            'fuseaux' => Reglages::listeFuseaux(),
            'serveur' => config('serveurs.nouveau'),
        ]);
    }

    public function enregistrer(Request $request, string $groupe)
    {
        abort_unless(isset(Reglages::GROUPES[$groupe]), 404);
        foreach (Reglages::GROUPES[$groupe] as $cle) {
            if (Reglages::CHAMPS[$cle]['type'] === 'nom') {
                $request->merge([$cle => mb_strtolower(trim((string) $request->input($cle)))]);
            }
        }
        $valeurs = Reglages::convertir($request->validate(Reglages::regles($groupe), Reglages::messages($groupe)));

        if ($groupe === 'panneau' && $valeurs['session_inactivite'] > $valeurs['session_max'] * 60) {
            throw ValidationException::withMessages(['session_inactivite' => 'La déconnexion sans action ne peut pas venir après la durée maximale.']);
        }
        if ($groupe === 'connexion' && $valeurs['connexion_essais_ip'] < $valeurs['connexion_essais']) {
            throw ValidationException::withMessages(['connexion_essais_ip' => 'Une adresse doit avoir au moins autant d’essais qu’un identifiant.']);
        }

        // Seulement ce qui change (le serveur ne recharge rien pour rien)
        $actuel = Reglages::valeurs();
        $changes = array_filter($valeurs, fn ($v, $cle) => $actuel[$cle] !== $v, ARRAY_FILTER_USE_BOTH);
        if (! $changes) {
            return back()->with('toast', 'Rien n’a changé.');
        }
        $panneau = array_filter($changes, fn ($cle) => Reglages::CHAMPS[$cle]['ou'] === 'panneau', ARRAY_FILTER_USE_KEY);
        $serveur = array_diff_key($changes, $panneau);
        $moi = $request->user();

        if ($panneau) {
            Reglages::poserPanneau($panneau, $moi);
        }

        $message = 'Réglages enregistrés.';
        if ($serveur) {
            $id = Reglages::demander($serveur, $moi);
            if (! $id) {
                return back()->withInput()->with('toast_erreur', 'Le serveur ne reçoit pas encore les réglages (installation à faire).');
            }
            $r = Reglages::attendre($id);
            if ($r && empty($r['ok'])) {
                return back()->withInput()->with('toast_erreur', 'Refusé par le serveur : '.implode(' · ', array_slice((array) ($r['messages'] ?? []), 0, 3)));
            }
            $message = $r ? 'Réglages appliqués sur le serveur.' : 'Demande envoyée : le serveur l’appliquera dans un instant.';
        }

        Alerte::envoyer('⚙️ <b>'.Alerte::e($moi->affiche()).'</b> a changé les réglages ('.Alerte::e(Reglages::TITRES[$groupe]).') :'."\n"
            .implode("\n", array_map(fn ($cle) => '• '.Alerte::e(Reglages::decrire($cle, $changes[$cle])), array_keys($changes))));

        return back()->with('toast', $message);
    }
}
