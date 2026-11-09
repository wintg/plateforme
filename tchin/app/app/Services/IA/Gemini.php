<?php

namespace App\Services\IA;

use App\Services\LetouArrete;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Gemini (API Generative Language) pour Letou (9 nov. 2026). Les signatures de pensée (thoughtSignature) de la
 * réponse en cours lui sont rendues telles quelles entre deux outils ; un appel d'outil venu d'une autre intelligence
 * porte la signature de remplacement prévue par Google.
 */
class Gemini
{
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/';

    /** Signature de remplacement pour un appel d'outil qui ne vient pas de Gemini (documentée par Google). */
    private const SANS_SIGNATURE = 'skip_thought_signature_validator';

    public static function repondre(array $q, string $cle): array
    {
        $modele = (string) $q['modele'];
        $flux = isset($q['flux']) && is_callable($q['flux']) ? $q['flux'] : null;
        $effort = (string) ($q['effort'] ?? 'medium');
        // Gemini 2.x : un budget de réflexion en jetons (0 = sans) ; Gemini 3 et plus : un niveau.
        $reflexion = str_starts_with($modele, 'gemini-2')
            ? ['thinkingBudget' => ['minimal' => 0, 'low' => 0, 'medium' => 1024, 'high' => 4096][$effort] ?? 1024]
            : ['thinkingLevel' => self::niveau($effort)];
        if (! empty($q['pensees']) && ($reflexion['thinkingBudget'] ?? 1) > 0) {
            $reflexion['includeThoughts'] = true;
        }
        $config = ['maxOutputTokens' => (int) ($q['max'] ?? 6000) + 4000, 'thinkingConfig' => $reflexion];
        if (! empty($q['json'])) {
            $config['responseMimeType'] = 'application/json';
        }
        $corps = ['systemInstruction' => ['parts' => [['text' => (string) ($q['systeme'] ?? '')]]], 'contents' => self::contenus($q['messages']), 'generationConfig' => $config];
        if (! empty($q['outils'])) {
            $corps['tools'] = [['functionDeclarations' => array_map(fn ($o) => ['name' => $o['name'], 'description' => $o['description'],
                'parametersJsonSchema' => self::schema($o['parameters'])], $q['outils'])]];
        }
        $envoyer = fn ($c) => $flux
            ? Http::withHeaders(['x-goog-api-key' => $cle])->timeout(150)->withOptions(['stream' => true])->accept('text/event-stream')->post(self::URL.$modele.':streamGenerateContent?alt=sse', $c)
            : Http::withHeaders(['x-goog-api-key' => $cle])->timeout(150)->acceptJson()->post(self::URL.$modele.':generateContent', $c);
        try {
            $r = $envoyer($corps);
            // Un réglage de réflexion que ce modèle ne connaît pas : la même demande sans lui.
            if ($r->status() === 400 && stripos((string) $r->body(), 'thinking') !== false) {
                unset($corps['generationConfig']['thinkingConfig']);
                $r = $envoyer($corps);
            }
        } catch (\Throwable $e) {
            throw new PanneIA('gemini', 'panne', $e->getMessage());
        }
        if (! $r->successful()) {
            $b = (string) $r->body();
            throw new PanneIA('gemini', PanneIA::genreDe($r->status(), $b), $b, $r->status());
        }

        $parts = [];
        $jetons = [0, 0];
        $fin = null;
        $lire = function (array $j) use (&$parts, &$jetons, &$fin, $flux) {
            if (isset($j['error'])) {
                $e = $j['error'];
                throw new PanneIA('gemini', PanneIA::genreDe((int) ($e['code'] ?? 500), json_encode($e)), (string) ($e['message'] ?? 'erreur'), (int) ($e['code'] ?? 0));
            }
            if (! empty($j['promptFeedback']['blockReason'])) {
                throw new PanneIA('gemini', 'refus', 'Bloqué : '.$j['promptFeedback']['blockReason']);
            }
            $c = $j['candidates'][0] ?? [];
            foreach ($c['content']['parts'] ?? [] as $p) {
                self::ajouterPart($parts, $p, $flux);
            }
            $fin = $c['finishReason'] ?? $fin;
            if (isset($j['usageMetadata'])) {
                $u = $j['usageMetadata'];
                $jetons = [(int) ($u['promptTokenCount'] ?? 0), (int) ($u['candidatesTokenCount'] ?? 0) + (int) ($u['thoughtsTokenCount'] ?? 0)];
            }
        };
        if ($flux) {
            $f = $r->toPsrResponse()->getBody();
            $tampon = '';
            while (! $f->eof()) {
                $tampon .= $f->read(4096);
                while (preg_match('/\r?\n\r?\n/', $tampon, $m, PREG_OFFSET_CAPTURE)) {
                    $bloc = substr($tampon, 0, $m[0][1]);
                    $tampon = substr($tampon, $m[0][1] + strlen($m[0][0]));
                    foreach (preg_split('/\r?\n/', $bloc) as $ligne) {
                        if (str_starts_with($ligne, 'data: ')) {
                            $lire(json_decode(substr($ligne, 6), true) ?: []);
                        }
                    }
                    if (connection_aborted()) {
                        throw new LetouArrete;
                    }
                }
                if (connection_aborted()) {
                    throw new LetouArrete;
                }
            }
            if (trim($tampon) !== '' && str_starts_with(trim($tampon), 'data: ')) {
                $lire(json_decode(substr(trim($tampon), 6), true) ?: []);
            }
        } else {
            $lire((array) $r->json());
        }
        if (in_array($fin, ['SAFETY', 'PROHIBITED_CONTENT', 'BLOCKLIST', 'SPII', 'RECITATION'], true) && ! $parts) {
            throw new PanneIA('gemini', 'refus', 'Bloqué : '.$fin);
        }
        if ($fin === null && ! $parts) {
            throw new PanneIA('gemini', 'panne', 'Réponse vide.');
        }

        $texte = '';
        $appels = [];
        $pensees = [];
        foreach ($parts as $p) {
            if (isset($p['functionCall'])) {
                // L'identifiant donné par Gemini (s'il en donne) ; sinon un des nôtres, qu'on ne lui renverra pas.
                $id = (string) ($p['functionCall']['id'] ?? '') ?: 'g'.Str::lower(Str::random(14));
                $appels[] = ['id' => $id, 'nom' => (string) $p['functionCall']['name'], 'args' => (array) ($p['functionCall']['args'] ?? []), 'gemini' => ! empty($p['functionCall']['id'])];
            } elseif (! empty($p['thought'])) {
                $pensees[] = (string) ($p['text'] ?? '');
            } elseif (isset($p['text'])) {
                $texte .= $p['text'];
            }
        }
        return ['texte' => $texte, 'appels' => $appels, 'pensees' => array_values(array_filter($pensees)), 'jetons' => $jetons,
            'assistant' => ['role' => 'assistant', 'texte' => $texte, 'appels' => $appels, 'brut' => ['f' => 'gemini', 'parts' => array_values($parts)]]];
    }

    /** Un morceau de réponse : les textes qui se suivent sont recollés, la signature reste sur son morceau. */
    private static function ajouterPart(array &$parts, array $p, ?callable $flux): void
    {
        $n = count($parts);
        if (isset($p['text']) && ! isset($p['functionCall'])) {
            $pense = ! empty($p['thought']);
            if (! $pense && $flux && $p['text'] !== '') {
                $flux(['t' => 'texte', 'd' => (string) $p['text']]);
            }
            if ($n && isset($parts[$n - 1]['text']) && ! isset($parts[$n - 1]['functionCall']) && ! empty($parts[$n - 1]['thought']) === $pense && ! isset($parts[$n - 1]['thoughtSignature'])) {
                $parts[$n - 1]['text'] .= $p['text'];
                if (isset($p['thoughtSignature'])) {
                    $parts[$n - 1]['thoughtSignature'] = $p['thoughtSignature'];
                }

                return;
            }
        } elseif (isset($p['functionCall']) && $flux) {
            $flux(['t' => 'outil', 'nom' => (string) ($p['functionCall']['name'] ?? '')]);
        }
        $parts[] = $p;
    }

    private static function niveau(string $e): string
    {
        return in_array($e, ['minimal', 'low', 'medium', 'high'], true) ? $e : 'medium';
    }

    /** Le schéma JSON des paramètres, tel quel ; un objet sans propriété garde « properties » vide. */
    private static function schema(array $p): array
    {
        if (array_key_exists('properties', $p) && (is_array($p['properties']) && ! $p['properties'])) {
            $p['properties'] = new \stdClass;
        }

        return $p;
    }

    /** Les messages communs au format de Gemini : user / model, rôles alternés, d'abord l'utilisateur. */
    public static function contenus(array $messages): array
    {
        $out = [];
        $ajouter = function (string $role, array $parts) use (&$out) {
            if (! $parts) {
                return;
            }
            $n = count($out);
            if ($n && $out[$n - 1]['role'] === $role) {
                $out[$n - 1]['parts'] = array_merge($out[$n - 1]['parts'], $parts);
            } else {
                $out[] = ['role' => $role, 'parts' => $parts];
            }
        };
        $noms = []; // l'appel d'outil de chaque résultat (son nom, et s'il venait de Gemini avec un identifiant)
        foreach ($messages as $m) {
            if ($m['role'] === 'user') {
                $parts = [];
                foreach (Cerveau::blocs($m['contenu']) as $b) {
                    if (in_array($b['type'], ['image', 'pdf'], true)) {
                        $parts[] = ['inlineData' => ['mimeType' => $b['type'] === 'pdf' ? 'application/pdf' : $b['mime'], 'data' => $b['data']]];
                    } elseif (trim((string) $b['texte']) !== '') {
                        $parts[] = ['text' => (string) $b['texte']];
                    }
                }
                $ajouter('user', $parts);
            } elseif ($m['role'] === 'assistant') {
                foreach ($m['appels'] ?? [] as $a) {
                    $noms[(string) $a['id']] = [(string) $a['nom'], ! empty($a['gemini'])];
                }
                if (($m['brut']['f'] ?? '') === 'gemini' && ! empty($m['brut']['parts'])) {
                    $ajouter('model', array_map(function ($p) {
                        if (isset($p['functionCall']) && empty($p['functionCall']['args'])) {
                            $p['functionCall']['args'] = new \stdClass;
                        }

                        return $p;
                    }, $m['brut']['parts']));
                    continue;
                }
                $parts = trim((string) $m['texte']) !== '' ? [['text' => (string) $m['texte']]] : [];
                foreach ($m['appels'] ?? [] as $a) {
                    $parts[] = ['functionCall' => ['name' => (string) $a['nom'], 'args' => $a['args'] ?: new \stdClass], 'thoughtSignature' => self::SANS_SIGNATURE];
                }
                $ajouter('model', $parts);
            } elseif ($m['role'] === 'outil') {
                [$nom, $avecId] = $noms[(string) $m['id']] ?? [(string) ($m['nom'] ?? ''), false];
                $sortie = json_decode((string) $m['sortie'], true);
                $ajouter('user', [['functionResponse' => array_filter(['name' => $nom ?: (string) ($m['nom'] ?? 'outil'), 'id' => $avecId ? (string) $m['id'] : null,
                    'response' => ['resultat' => $sortie ?? (string) $m['sortie']]], fn ($v) => $v !== null)]]);
            }
        }
        if ($out && $out[0]['role'] !== 'user') {
            array_unshift($out, ['role' => 'user', 'parts' => [['text' => '(suite de la discussion)']]]);
        }

        return $out;
    }
}
