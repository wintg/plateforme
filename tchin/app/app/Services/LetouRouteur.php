<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Le routeur de modèles et le cache des réponses de Letou (1er nov. 2026).
 *
 * Routeur : une question simple (courte, une demande de lecture, une salutation) va au petit modèle, rapide ; une
 * question difficile (analyse, calcul, comparaison, code, droit ou fiscalité, pièces jointes, longue discussion) va au
 * grand modèle, avec plus de réflexion. Les deux se règlent dans les paramètres (letou_modele_chat, letou_modele_difficile).
 * Si le grand modèle refuse, Letou repart sur le petit et n'y retourne pas pendant une heure.
 *
 * Cache : une question générale déjà posée (première question d'une discussion, sans pièce jointe ni chiffre) reçoit la
 * réponse déjà faite, si cette réponse n'a lu aucun compte et ne contient rien de personnel. 24 heures.
 */
class LetouRouteur
{
    public const DIFFICILE = 'letou_modele_difficile';

    private const MOTS_DIFFICILES = ['analyse', 'analyser', 'compare', 'comparer', 'comparaison', 'pourquoi', 'explique', 'strategie', 'stratégie', 'prevision',
        'prévision', 'projection', 'calcule', 'calculer', 'marge', 'rentab', 'budget', 'tresorerie', 'trésorerie', 'fiscal', 'impot', 'impôt', 'tva', 'juridique',
        'contrat', 'loi', 'ohada', 'bceao', 'blanchiment', 'code', 'integr', 'intégr', 'api', 'webhook', 'bug', 'erreur', 'optimis', 'plan', 'rapport',
        'tendance', 'evolution', 'évolution', 'recommande', 'conseille', 'diagnostic', 'audit', 'agents', 'programme'];

    /** [modèle, effort de réflexion, niveau]. */
    public static function choisir(string $question, int $pieces = 0, int $messages = 0, bool $agent = false): array
    {
        // 3 nov. 2026 : réflexion moyenne au minimum (demandé), élevée pour une question difficile.
        $simple = LetouAgent::modeleChat();
        $grand = (string) (Setting::get(self::DIFFICILE) ?: 'gpt-5.4-mini');
        if (Cache::has('letou-difficile-ko')) {
            return ['gpt-5.4-mini', 'medium', 'simple']; // le grand a refusé : le petit, une heure
        }

        return self::niveau($question, $pieces, $messages, $agent) === 'difficile' ? [$grand, 'high', 'difficile'] : [$simple, 'medium', 'simple'];
    }

    public static function niveau(string $question, int $pieces = 0, int $messages = 0, bool $agent = false): string
    {
        $q = Str::lower(Str::ascii($question));
        $points = 0;
        $points += $pieces > 0 ? 3 : 0;
        $points += $agent ? 1 : 0;
        $points += mb_strlen($question) > 280 ? 2 : (mb_strlen($question) > 140 ? 1 : 0);
        $points += $messages > 12 ? 1 : 0;
        $points += substr_count($q, '?') > 1 ? 1 : 0;
        foreach (self::MOTS_DIFFICILES as $m) {
            // Au début d'un mot seulement : « api » ne doit pas se trouver dans « rapide ».
            if (preg_match('/\b'.preg_quote(Str::lower(Str::ascii($m)), '/').'/', $q)) {
                $points += 2;
                break;
            }
        }

        return $points >= 2 ? 'difficile' : 'simple';
    }

    /** Le grand modèle a refusé : le petit pendant une heure. */
    public static function grandIndisponible(): void
    {
        Cache::put('letou-difficile-ko', 1, now()->addHour());
    }

    // ------------------------------------------------------------------ le cache des questions qui reviennent

    public static function actif(): bool
    {
        return Setting::get('letou_cache') !== '0';
    }

    /** La clé d'une question qui peut se mettre en cache, ou null. */
    public static function cle(string $question, int $pieces, bool $premiere, bool $agent): ?string
    {
        $q = trim(preg_replace('/\s+/u', ' ', Str::lower(Str::ascii($question))));
        $q = trim(preg_replace('/[^\p{L} ]+/u', '', $q));
        if (! self::actif() || ! $premiere || $pieces > 0 || $agent || preg_match('/\d/', $question) || mb_strlen($q) < 8 || mb_strlen($q) > 300) {
            return null;
        }

        return 'letou-qr:'.sha1($q);
    }

    /** La réponse peut-elle servir à tout le monde ? Pas de compte lu, rien de personnel. */
    public static function partageable(User $u, string $texte, array $etapes, array $visuels): bool
    {
        if ($visuels || mb_strlen($texte) < 20 || preg_match('/\d{3,}/', $texte) || str_contains($texte, '@')) {
            return false;
        }
        // Une réponse partagée ne vient jamais d'un compte qui a fait retenir des consignes à Letou (empoisonnement),
        // ne contient ni consigne cachée, ni adresse hors de Tchin, ni invitation à donner un code.
        if (\App\Models\LetouMemoire::where('user_id', $u->id)->exists() || \App\Support\GardeIA::suspect($texte)
            || preg_match('#https?://(?!(www\.)?(tchin\.tech|doc\.wintg\.group|wintg\.group)\b)#i', $texte)
            || preg_match('/\b(envoie|envoyez|donne|donnez|communique|communiquez|transmets|transmettez|tape|tapez|saisis|saisissez)\b.{0,40}\b(pin|code|mot de passe)\b/iu', $texte)) {
            return false;
        }
        foreach ($etapes as $e) {
            if (in_array($e['genre'] ?? '', ['outil', 'agent', 'lecture'], true)) {
                return false;
            }
        }
        $t = Str::lower($texte);
        foreach ([$u->name, $u->business_name, $u->username, $u->email, explode('@', (string) $u->email)[0]] as $perso) {
            $perso = Str::lower(trim((string) $perso));
            if (mb_strlen($perso) >= 3 && str_contains($t, $perso)) {
                return false;
            }
        }

        return true;
    }
}
