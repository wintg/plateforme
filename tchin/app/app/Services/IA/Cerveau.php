<?php

namespace App\Services\IA;

use App\Models\Setting;
use App\Services\LetouArrete;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Les trois intelligences de Letou (9 nov. 2026) : OpenAI, Claude et Gemini.
 *
 * À chaque question, l'ordre est tiré au hasard parmi celles qui ont une clé et ne sont pas écartées ; si la première
 * ne répond pas (plus de crédit, clé refusée, panne, trop de demandes), la suivante prend la relève, sans que le
 * marchand le voie (sauf si du texte était déjà parti à l'écran). Une intelligence en panne est écartée un moment
 * (PanneIA) et l'équipe est prévenue sur Telegram, une fois au début de la panne et une fois quand elle répond de nouveau.
 *
 * Les messages sont dans un format commun, traduit pour chaque fournisseur (OpenAi, Claude, Gemini) :
 *  - ['role' => 'user', 'contenu' => texte | [['type' => 'texte', 'texte' => …], ['type' => 'image', 'mime' => …, 'data' => base64], ['type' => 'pdf', 'nom' => …, 'data' => base64]]]
 *  - ['role' => 'assistant', 'texte' => …, 'appels' => [['id' => …, 'nom' => …, 'args' => […]]], 'brut' => ['f' => fournisseur, …]]
 *  - ['role' => 'outil', 'id' => …, 'nom' => …, 'sortie' => texte]
 * « brut » garde la réponse exacte du fournisseur (raisonnement signé, signatures) pour la lui rendre telle quelle
 * pendant la même réponse ; un autre fournisseur ne lit que le texte et les appels.
 */
class Cerveau
{
    public const NOMS = ['openai' => 'OpenAI', 'claude' => 'Claude', 'gemini' => 'Gemini'];

    /**
     * Les modèles par défaut, les moins chers de chaque famille (demandé le 9 nov. 2026 ; réglables dans /wintg/letou).
     * OpenAI : nano pour les petites tâches (titres, corrections), mini pour discuter et agir (nano est trop faible
     * pour la soixantaine d'outils de Letou). Claude : Haiku. Gemini : 2.5 Flash-Lite (0,10 $ / 0,40 $ le million, moins cher que 3.5).
     */
    public const DEFAUTS = [
        'openai' => ['rapide' => 'gpt-5.4-nano', 'simple' => 'gpt-5.4-mini', 'difficile' => 'gpt-5.4-mini'],
        'claude' => ['rapide' => 'claude-haiku-5-5', 'simple' => 'claude-haiku-5-5', 'difficile' => 'claude-haiku-5-5'],
        'gemini' => ['rapide' => 'gemini-2.5-flash-lite', 'simple' => 'gemini-2.5-flash-lite', 'difficile' => 'gemini-2.5-flash-lite'],
    ];

    private const REGLAGES_MODELES = [
        'openai' => ['rapide' => 'ia_openai_rapide', 'simple' => 'letou_modele_chat', 'difficile' => 'letou_modele_difficile'],
        'claude' => ['rapide' => 'ia_claude_modele', 'simple' => 'ia_claude_modele', 'difficile' => 'ia_claude_difficile'],
        'gemini' => ['rapide' => 'ia_gemini_modele', 'simple' => 'ia_gemini_modele', 'difficile' => 'ia_gemini_difficile'],
    ];

    /** Combien de temps une intelligence est écartée, selon la panne (secondes). */
    private const ECARTEE = ['credit' => 1800, 'cle' => 1800, 'limite' => 120, 'panne' => 180];

    // ------------------------------------------------------------------ clés et réglages

    public static function cle(string $f): ?string
    {
        $c = trim((string) Setting::getSecret($f.'_cle'));

        return $c !== '' ? $c : null;
    }

    /** Une clé, et pas coupée à la main dans l'administration. */
    public static function actif(string $f): bool
    {
        return self::cle($f) !== null && (string) Setting::get('ia_actif_'.$f, '1') !== '0';
    }

    public static function pret(): bool
    {
        foreach (array_keys(self::NOMS) as $f) {
            if (self::actif($f)) {
                return true;
            }
        }

        return false;
    }

    public static function modele(string $f, string $niveau = 'simple'): string
    {
        $niveau = isset(self::DEFAUTS[$f][$niveau]) ? $niveau : 'simple';
        $m = trim((string) Setting::get(self::REGLAGES_MODELES[$f][$niveau]));
        if ($m === '' && $niveau === 'difficile') {
            $m = trim((string) Setting::get(self::REGLAGES_MODELES[$f]['simple']));
        }

        return $m !== '' ? $m : self::DEFAUTS[$f][$niveau];
    }

    /** L'intelligence est-elle écartée en ce moment ? ['genre', 'message', 'depuis', 'jusqua'] ou null. */
    public static function enPanne(string $f): ?array
    {
        $p = Cache::get('ia-panne:'.$f);

        return is_array($p) && ($p['jusqua'] ?? 0) > time() ? $p : null;
    }

    /**
     * L'ordre d'essai : au hasard parmi celles qui marchent ($prefere d'abord, pour finir une réponse commencée),
     * puis celles qui sont écartées (une dernière chance si toutes les autres ont échoué).
     */
    public static function ordre(?string $prefere = null, array $sauf = []): array
    {
        $bonnes = [];
        $ecartees = [];
        foreach (array_keys(self::NOMS) as $f) {
            if (! self::actif($f) || in_array($f, $sauf, true)) {
                continue;
            }
            if (self::enPanne($f)) {
                $ecartees[] = $f;
            } else {
                $bonnes[] = $f;
            }
        }
        shuffle($bonnes);
        if ($prefere && in_array($prefere, $bonnes, true)) {
            $bonnes = array_values(array_unique(array_merge([$prefere], $bonnes)));
        }

        return array_merge($bonnes, $ecartees);
    }

    public static function adaptateur(string $f): string
    {
        return match ($f) {
            'openai' => OpenAi::class,
            'claude' => Claude::class,
            'gemini' => Gemini::class,
        };
    }

    // ------------------------------------------------------------------ répondre

    /**
     * Une réponse, par la première intelligence qui répond.
     * $q : systeme, messages, outils ([name, description, parameters]), niveau (rapide|simple|difficile),
     * effort (minimal|low|medium|high), max, json, pensees (résumés du raisonnement), flux (callable : texte et outils en direct).
     * Rend : texte, appels, pensees, jetons [entrée, sortie], assistant (le message à garder), fournisseur, modele.
     */
    public static function repondre(array $q, ?string $prefere = null, array $sauf = []): array
    {
        $q['messages'] = self::normaliser((array) ($q['messages'] ?? []));
        $essais = self::ordre($prefere, $sauf);
        if (! $essais) {
            throw new \RuntimeException('Letou ne répond pas pour le moment. Réessayez dans un instant.');
        }
        foreach ($essais as $f) {
            $emis = false;
            $essai = $q;
            if (isset($q['flux']) && is_callable($q['flux'])) {
                $flux = $q['flux'];
                $essai['flux'] = function (array $e) use (&$emis, $flux) {
                    if (($e['t'] ?? '') === 'texte' && ($e['d'] ?? '') !== '') {
                        $emis = true;
                    }
                    $flux($e);
                };
            }
            $modele = self::modele($f, (string) ($q['niveau'] ?? 'simple'));
            try {
                $r = self::adaptateur($f)::repondre($essai + ['modele' => $modele], (string) self::cle($f));
                self::retablie($f);

                return $r + ['fournisseur' => $f, 'modele' => $modele];
            } catch (LetouArrete $e) {
                throw $e;
            } catch (PanneIA $e) {
                self::noter($e);
            } catch (\Throwable $e) {
                self::noter(new PanneIA($f, 'panne', $e->getMessage()));
            }
            // Du texte est déjà parti à l'écran : changer d'intelligence le répéterait ; on s'arrête là.
            if ($emis) {
                throw new \RuntimeException('Letou ne répond pas pour le moment. Réessayez dans un instant.');
            }
        }

        throw new \RuntimeException('Letou ne répond pas pour le moment. Réessayez dans un instant.');
    }

    /**
     * Une demande simple (titre, correction, résumé, JSON) : le texte, ou null si aucune ne répond.
     * $entree : le texte, ou des messages [['role' => 'user'|'assistant', 'content' => texte]].
     */
    public static function demander(string $systeme, string|array $entree, string $niveau = 'rapide', int $max = 1500, bool $json = false, string $effort = 'minimal'): ?string
    {
        $messages = is_string($entree) ? [['role' => 'user', 'contenu' => $entree]] : $entree;
        try {
            $r = self::repondre(['systeme' => $systeme, 'messages' => $messages, 'niveau' => $niveau, 'effort' => $effort, 'max' => $max, 'json' => $json]);
        } catch (\Throwable $e) {
            Log::warning('ia.demander', ['erreur' => Str::limit($e->getMessage(), 200)]);

            return null;
        }
        $t = trim(str_replace(['—', '–'], '-', (string) $r['texte']));

        return $t !== '' ? $t : null;
    }

    /** Un JSON rendu par une intelligence, même entouré de ```json … ``` ou d'une phrase. */
    public static function json(?string $t): ?array
    {
        if ($t === null) {
            return null;
        }
        $j = json_decode($t, true);
        if (! is_array($j) && preg_match('/\{.*\}/s', $t, $m)) {
            $j = json_decode($m[0], true);
        }

        return is_array($j) ? $j : null;
    }

    /** Les messages au format commun (accepte aussi l'ancien « content »), sans message vide. */
    public static function normaliser(array $messages): array
    {
        $out = [];
        foreach ($messages as $m) {
            $role = $m['role'] ?? 'user';
            if ($role === 'user') {
                $c = $m['contenu'] ?? ($m['content'] ?? '');
                if ((is_string($c) && trim($c) === '') || (is_array($c) && ! $c)) {
                    continue;
                }
                $out[] = ['role' => 'user', 'contenu' => $c];
            } elseif ($role === 'assistant') {
                $t = (string) ($m['texte'] ?? ($m['content'] ?? ''));
                if (trim($t) === '' && empty($m['appels']) && empty($m['brut'])) {
                    continue;
                }
                $out[] = ['role' => 'assistant', 'texte' => $t] + array_intersect_key($m, ['appels' => 1, 'brut' => 1]);
            } elseif ($role === 'outil') {
                $out[] = ['role' => 'outil', 'id' => (string) $m['id'], 'nom' => (string) ($m['nom'] ?? ''), 'sortie' => (string) ($m['sortie'] ?? '')];
            }
        }

        return $out;
    }

    /** Le contenu d'un message du marchand en blocs : texte, images, PDF. */
    public static function blocs(string|array $c): array
    {
        return is_string($c) ? [['type' => 'texte', 'texte' => $c]] : $c;
    }

    // ------------------------------------------------------------------ pannes et alertes

    public static function noter(PanneIA $e): void
    {
        $f = $e->fournisseur;
        Log::warning('ia.panne', ['fournisseur' => $f, 'genre' => $e->genre, 'statut' => $e->statut, 'message' => Str::limit($e->getMessage(), 300)]);
        if (! isset(self::ECARTEE[$e->genre])) {
            return; // une demande refusée ou un refus du modèle : rien à écarter
        }
        Cache::put('ia-panne:'.$f, ['genre' => $e->genre, 'message' => Str::limit($e->getMessage(), 200), 'depuis' => (Cache::get('ia-panne:'.$f)['depuis'] ?? time()),
            'jusqua' => time() + self::ECARTEE[$e->genre]], now()->addDay());
        // Une panne passagère (un 503, un délai) ne prévient personne ; trois de suite en 15 minutes, si.
        $echecs = (int) Cache::get('ia-echecs:'.$f, 0) + 1;
        Cache::put('ia-echecs:'.$f, $echecs, now()->addMinutes(15));
        if (! in_array($e->genre, ['credit', 'cle'], true) && $echecs < 3) {
            return;
        }
        // Une alerte par panne (gardée en base : vider le cache ne renvoie pas l'alerte).
        if (Setting::get('ia_alerte_'.$f)) {
            return;
        }
        Setting::put('ia_alerte_'.$f, (string) now());
        $pourquoi = ['credit' => 'plus de crédit', 'cle' => 'clé refusée', 'limite' => 'trop de demandes', 'panne' => 'ne répond pas'][$e->genre];
        $autres = collect(array_keys(self::NOMS))->filter(fn ($x) => $x !== $f && self::actif($x) && ! self::enPanne($x))->map(fn ($x) => self::NOMS[$x])->implode(' et ');
        self::alerter('🧠 Letou : '.self::NOMS[$f].' ne répond plus ('.$pourquoi.'). '
            .($autres !== '' ? 'Letou continue avec '.$autres.'.' : 'AUCUNE autre intelligence ne répond : Letou est à l’arrêt.')
            .($e->genre === 'credit' ? ' Rechargez le compte '.self::NOMS[$f].'.' : '').' Voir /wintg/letou.');
    }

    /** Elle a répondu : plus écartée ; si l'équipe avait été prévenue, elle l'est du retour. */
    public static function retablie(string $f): void
    {
        Cache::forget('ia-panne:'.$f);
        Cache::forget('ia-echecs:'.$f);
        if (Setting::get('ia_alerte_'.$f)) {
            Setting::put('ia_alerte_'.$f, null);
            self::alerter('✅ Letou : '.self::NOMS[$f].' répond de nouveau.');
        }
    }

    public static function alerter(string $texte): void
    {
        try {
            app(\App\Services\NotificationEquipe::class)->alerte($texte);
        } catch (\Throwable $e) {
            Log::warning('ia.alerte', ['erreur' => $e->getMessage()]);
        }
    }

    // ------------------------------------------------------------------ l'administration

    /** L'état de chaque intelligence pour /wintg/letou. */
    public static function etat(): array
    {
        $out = [];
        foreach (self::NOMS as $f => $nom) {
            $p = self::enPanne($f);
            $out[$f] = ['nom' => $nom, 'cle' => self::cle($f) !== null, 'actif' => (string) Setting::get('ia_actif_'.$f, '1') !== '0',
                'modeles' => ['simple' => self::modele($f, 'simple'), 'difficile' => self::modele($f, 'difficile'), 'rapide' => self::modele($f, 'rapide')],
                'panne' => $p ? ['genre' => $p['genre'], 'message' => $p['message'], 'depuis' => $p['depuis'] ?? null, 'jusqua' => $p['jusqua']] : null];
        }

        return $out;
    }

    /** Une petite question à une intelligence précise : ['ok', 'texte' | 'message', 'ms']. */
    public static function tester(string $f): array
    {
        if (! self::cle($f)) {
            return ['ok' => false, 'message' => 'Pas de clé.'];
        }
        $t0 = microtime(true);
        try {
            $r = self::adaptateur($f)::repondre(['systeme' => 'Réponds en français, en une phrase courte.', 'messages' => [['role' => 'user', 'contenu' => 'Dis bonjour à l’équipe de Tchin.']],
                'niveau' => 'rapide', 'effort' => 'minimal', 'max' => 300, 'modele' => self::modele($f, 'rapide')], (string) self::cle($f));
            self::retablie($f);

            return ['ok' => true, 'texte' => Str::limit(trim((string) $r['texte']), 160), 'ms' => (int) ((microtime(true) - $t0) * 1000)];
        } catch (PanneIA $e) {
            self::noter($e);

            return ['ok' => false, 'message' => ['credit' => 'Plus de crédit', 'cle' => 'Clé refusée', 'limite' => 'Trop de demandes', 'panne' => 'Ne répond pas', 'requete' => 'Demande refusée', 'refus' => 'Refus'][$e->genre]
                .' : '.Str::limit($e->getMessage(), 160), 'ms' => (int) ((microtime(true) - $t0) * 1000)];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => Str::limit($e->getMessage(), 160)];
        }
    }
}
