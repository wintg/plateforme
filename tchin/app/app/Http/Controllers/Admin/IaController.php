<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\LetouAgent;
use App\Services\LetouRouteur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Les IA de Tchin (1er nov. 2026) : traces du serveur MCP et de Letou (appels, erreurs, latence, cache, garde-fous,
 * jetons), dernières évaluations (tchin:evals-ia), et les réglages du routeur et du cache de Letou.
 */
class IaController extends Controller
{
    public function index(Request $request)
    {
        $jours = in_array((int) $request->query('jours', 1), [1, 7, 30], true) ? (int) $request->query('jours', 1) : 1;
        $depuis = now()->subDays($jours);
        $base = DB::table('ia_traces')->where('created_at', '>=', $depuis);
        $parSource = (clone $base)->selectRaw("source, count(*) n, sum(statut = 'erreur') erreurs, sum(statut = 'refus') refus, sum(statut = 'cache') caches, sum(garde) garde, avg(duree_ms) moyenne, sum(coalesce(jetons_entree,0)) je, sum(coalesce(jetons_sortie,0)) js")
            ->groupBy('source')->get()->keyBy('source');
        $outils = (clone $base)->selectRaw("source, quoi, count(*) n, sum(statut = 'erreur') erreurs, sum(statut = 'cache') caches, avg(duree_ms) moyenne, max(duree_ms) pire")
            ->groupBy('source', 'quoi')->orderByDesc('n')->limit(40)->get();
        $niveaux = (clone $base)->where('source', 'letou')->selectRaw('niveau, modele, count(*) n, avg(duree_ms) moyenne')->groupBy('niveau', 'modele')->get();
        $durees = (clone $base)->where('statut', '!=', 'cache')->orderBy('duree_ms')->pluck('duree_ms');
        $p95 = $durees->isNotEmpty() ? (int) $durees[(int) floor(0.95 * ($durees->count() - 1))] : 0;
        $lot = DB::table('ia_evals')->latest('id')->value('lot');

        return view('admin.ia', [
            'jours' => $jours, 'parSource' => $parSource, 'outils' => $outils, 'niveaux' => $niveaux, 'p95' => $p95,
            'erreurs' => (clone $base)->whereIn('statut', ['erreur', 'refus'])->latest('id')->limit(15)->get(),
            'lot' => $lot, 'evals' => $lot ? DB::table('ia_evals')->where('lot', $lot)->orderBy('id')->get() : collect(),
            'simple' => LetouAgent::modeleChat(), 'difficile' => (string) (Setting::get(LetouRouteur::DIFFICILE) ?: 'gpt-5.4'),
            'cache' => LetouRouteur::actif(), 'difficileKo' => \Illuminate\Support\Facades\Cache::has('letou-difficile-ko'),
        ]);
    }

    public function reglages(Request $request)
    {
        $d = $request->validate([
            'simple' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9.\-]+$/'],
            'difficile' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9.\-]+$/'],
            'cache' => ['nullable', 'boolean'],
        ], ['simple.regex' => 'Un nom de modèle : lettres minuscules, chiffres, points et tirets.', 'difficile.regex' => 'Un nom de modèle : lettres minuscules, chiffres, points et tirets.']);
        Setting::put('letou_modele_chat', $d['simple']);
        Setting::put(LetouRouteur::DIFFICILE, $d['difficile']);
        Setting::put('letou_cache', ! empty($d['cache']) ? '1' : '0');
        \Illuminate\Support\Facades\Cache::forget('letou-difficile-ko');

        return back()->with('ok', 'Réglages de Letou enregistrés.');
    }

    public function evaluer()
    {
        Artisan::call('tchin:evals-ia');

        return back()->with('ok', 'Évaluations lancées : les résultats sont ci-dessous.');
    }
}
