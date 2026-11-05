<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Les traces des IA (1er nov. 2026) : une ligne par appel d'outil du serveur MCP et par réponse de Letou, dans
 * ia_traces (30 jours, tchin:traces-purger) : qui (compte, IA), quoi (outil ou modèle), statut, durée, cache, jetons,
 * garde-fous. Aucune donnée personnelle : pas de question, pas de réponse, l'adresse IP réduite à une empreinte.
 * Une injection détectée prévient l'équipe (une fois par heure). Vue : /wintg/ia.
 */
class TracesIA
{
    public static ?string $trace = null;

    public static function trace(): string
    {
        return self::$trace ??= Str::lower(Str::random(16));
    }

    /**
     * L'évaluation du jour (tchin:evals-ia, 5 nov. 2026) : ses appels portent X-Tchin-Eval, un jeton tiré au hasard dont
     * seule l'empreinte est gardée 15 min. Son attaque d'essai est tracée (client « eval ») mais ne prévient pas l'équipe.
     */
    public static function estEvaluation(): bool
    {
        $j = (string) request()?->header('X-Tchin-Eval');
        $h = Cache::get('ia-eval-jeton');

        return $j !== '' && is_string($h) && hash_equals($h, hash('sha256', $j));
    }

    public static function noter(array $l): void
    {
        $l += ['source' => 'mcp', 'statut' => 'ok', 'garde' => 0];
        $eval = self::estEvaluation();
        if ($eval) {
            $l['client'] ??= 'eval';
        }
        try {
            DB::table('ia_traces')->insert([
                'source' => $l['source'], 'trace' => self::trace(), 'user_id' => $l['user_id'] ?? null, 'client' => isset($l['client']) ? Str::limit((string) $l['client'], 64, '') : null,
                'edition' => $l['edition'] ?? null, 'quoi' => Str::limit((string) ($l['quoi'] ?? ''), 60, ''), 'modele' => $l['modele'] ?? null, 'niveau' => $l['niveau'] ?? null,
                'statut' => $l['statut'], 'duree_ms' => (int) ($l['duree_ms'] ?? 0), 'jetons_entree' => $l['jetons_entree'] ?? null, 'jetons_sortie' => $l['jetons_sortie'] ?? null,
                'taille' => (int) ($l['taille'] ?? 0), 'garde' => (int) $l['garde'], 'ip' => substr(hash('sha256', (string) request()?->ip().config('app.key')), 0, 16),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('ia.traces', ['erreur' => $e->getMessage()]);
        }
        if ($l['garde'] > 0) {
            Log::warning('ia.garde', ['source' => $l['source'], 'quoi' => $l['quoi'] ?? null, 'user' => $l['user_id'] ?? null, 'trace' => self::trace(), 'nombre' => $l['garde']]);
            if (! $eval && Cache::add('ia-garde-alerte', 1, now()->addHour())) {
                try {
                    app(\App\Services\NotificationEquipe::class)->alerte('🛡️ IA : '.$l['garde'].' texte(s) qui donnaient des consignes à une IA ont été masqués ('.($l['source'] ?? '').' · '.($l['quoi'] ?? '').', trace '.self::trace().'). Voir /wintg/ia.');
                } catch (\Throwable $e) {
                }
            }
        }
    }
}
