<?php

namespace App\Services\IA;

use App\Services\LetouArrete;
use Illuminate\Support\Facades\Http;

/**
 * OpenAI (API Responses) pour Letou (9 nov. 2026). Sans suite chez OpenAI (store false) : toute la discussion est
 * envoyée à chaque fois, avec le raisonnement chiffré de la réponse en cours (include reasoning.encrypted_content)
 * pour qu'il garde le fil entre deux outils.
 */
class OpenAi
{
    private const URL = 'https://api.openai.com/v1/responses';

    public static function repondre(array $q, string $cle): array
    {
        $modele = (string) $q['modele'];
        $corps = ['model' => $modele, 'instructions' => (string) ($q['systeme'] ?? ''), 'input' => self::entree($q['messages']),
            'max_output_tokens' => (int) ($q['max'] ?? 6000), 'store' => false];
        if (! empty($q['outils'])) {
            $corps['tools'] = array_map(fn ($o) => ['type' => 'function', 'name' => $o['name'], 'description' => $o['description'], 'parameters' => $o['parameters'], 'strict' => false], $q['outils']);
        }
        if (preg_match('/^(gpt-5|o\d)/', $modele)) {
            // « minimal » n'existe plus depuis gpt-5.1 (« none » à la place) : refusé par gpt-5.4-mini le 9 nov. 2026.
            $effort = (string) ($q['effort'] ?? 'medium');
            if ($effort === 'minimal' && preg_match('/^gpt-5\.\d/', $modele)) {
                $effort = 'none';
            }
            $corps['reasoning'] = ['effort' => $effort] + (! empty($q['pensees']) ? ['summary' => 'auto'] : []);
            $corps['include'] = ['reasoning.encrypted_content'];
            // Le raisonnement mange la limite : de la place en plus pour la réponse.
            $corps['max_output_tokens'] += 2000;
        }
        if (! empty($q['json'])) {
            $corps['text'] = ['format' => ['type' => 'json_object']];
        }
        $flux = isset($q['flux']) && is_callable($q['flux']) ? $q['flux'] : null;
        $r = $flux ? self::enDirect($corps, $cle, $flux) : self::dUnBloc($corps, $cle);

        return self::lire($r);
    }

    private static function dUnBloc(array $corps, string $cle): array
    {
        $envoyer = fn ($c) => Http::withToken($cle)->timeout(120)->acceptJson()->post(self::URL, $c);
        try {
            $r = $envoyer($corps);
            // Un compte sans résumé de raisonnement : la même demande sans lui.
            if ($r->status() === 400 && str_contains($r->body(), 'summary') && isset($corps['reasoning']['summary'])) {
                unset($corps['reasoning']['summary']);
                $r = $envoyer($corps);
            }
            // Un niveau de réflexion que ce modèle ne connaît pas : « low », qui existe partout.
            if ($r->status() === 400 && str_contains($r->body(), 'reasoning.effort') && isset($corps['reasoning'])) {
                $corps['reasoning']['effort'] = 'low';
                $r = $envoyer($corps);
            }
        } catch (\Throwable $e) {
            throw new PanneIA('openai', 'panne', $e->getMessage());
        }
        if (! $r->successful()) {
            throw new PanneIA('openai', PanneIA::genreDe($r->status(), $r->body()), $r->body(), $r->status());
        }

        return (array) $r->json();
    }

    /** En direct : chaque morceau de texte part tout de suite ; la réponse complète (response.completed) est rendue. */
    private static function enDirect(array $corps, string $cle, callable $flux): array
    {
        $corps['stream'] = true;
        $envoyer = fn ($c) => Http::withToken($cle)->withOptions(['stream' => true])->timeout(150)->accept('text/event-stream')->post(self::URL, $c);
        try {
            $r = $envoyer($corps);
            if ($r->status() === 400 && isset($corps['reasoning'])) {
                // Pas de résumé de raisonnement pour ce compte, ou un niveau inconnu de ce modèle : sans résumé, en « low ».
                unset($corps['reasoning']['summary']);
                $corps['reasoning']['effort'] = in_array($corps['reasoning']['effort'], ['none', 'minimal'], true) ? 'low' : $corps['reasoning']['effort'];
                $r = $envoyer($corps);
            }
        } catch (\Throwable $e) {
            throw new PanneIA('openai', 'panne', $e->getMessage());
        }
        if (! $r->successful()) {
            $b = (string) $r->body();
            throw new PanneIA('openai', PanneIA::genreDe($r->status(), $b), $b, $r->status());
        }
        $f = $r->toPsrResponse()->getBody();
        $tampon = '';
        $final = null;
        while (! $f->eof()) {
            $tampon .= $f->read(4096);
            while (($pos = strpos($tampon, "\n\n")) !== false) {
                $bloc = substr($tampon, 0, $pos);
                $tampon = substr($tampon, $pos + 2);
                foreach (explode("\n", $bloc) as $ligne) {
                    if (! str_starts_with($ligne, 'data: ')) {
                        continue;
                    }
                    $j = json_decode(substr($ligne, 6), true) ?: [];
                    $type = $j['type'] ?? '';
                    if ($type === 'response.output_text.delta') {
                        $flux(['t' => 'texte', 'd' => (string) ($j['delta'] ?? '')]);
                    } elseif ($type === 'response.output_item.added' && (($j['item']['type'] ?? '') === 'function_call')) {
                        $flux(['t' => 'outil', 'nom' => (string) ($j['item']['name'] ?? '')]);
                    } elseif ($type === 'response.completed') {
                        $final = $j['response'] ?? null;
                    } elseif ($type === 'response.failed' || $type === 'error') {
                        // Le crédit épuisé arrive ici (HTTP 200, puis « error ») : il faut le reconnaître.
                        $err = $j['response']['error'] ?? ($j['error'] ?? $j);
                        $texte = json_encode($err, JSON_UNESCAPED_UNICODE);
                        $code = (string) ($err['code'] ?? ($err['type'] ?? ''));
                        $genre = str_contains($code, 'quota') || str_contains($code, 'credit') ? 'credit'
                            : (str_contains($code, 'rate_limit') ? 'limite' : (str_contains($code, 'invalid_prompt') || str_contains($code, 'invalid_request') ? 'requete' : 'panne'));
                        throw new PanneIA('openai', $genre, (string) $texte);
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
        if (! $final) {
            throw new PanneIA('openai', 'panne', 'Réponse coupée.');
        }

        return $final;
    }

    /** La réponse au format commun. */
    private static function lire(array $r): array
    {
        $texte = '';
        $appels = [];
        $pensees = [];
        foreach ($r['output'] ?? [] as $o) {
            $type = $o['type'] ?? '';
            if ($type === 'message') {
                foreach ($o['content'] ?? [] as $c) {
                    if (($c['type'] ?? '') === 'output_text') {
                        $texte .= $c['text'];
                    } elseif (($c['type'] ?? '') === 'refusal') {
                        throw new PanneIA('openai', 'refus', (string) ($c['refusal'] ?? 'refus'));
                    }
                }
            } elseif ($type === 'function_call') {
                $appels[] = ['id' => (string) $o['call_id'], 'nom' => (string) $o['name'], 'args' => json_decode((string) ($o['arguments'] ?? '{}'), true) ?: []];
            } elseif ($type === 'reasoning') {
                foreach ($o['summary'] ?? [] as $x) {
                    $pensees[] = (string) ($x['text'] ?? '');
                }
            }
        }
        $brut = array_values(array_filter($r['output'] ?? [], fn ($o) => in_array($o['type'] ?? '', ['reasoning', 'message', 'function_call'], true)));

        return ['texte' => $texte, 'appels' => $appels, 'pensees' => array_values(array_filter($pensees)),
            'jetons' => [(int) ($r['usage']['input_tokens'] ?? 0), (int) ($r['usage']['output_tokens'] ?? 0)],
            'assistant' => ['role' => 'assistant', 'texte' => $texte, 'appels' => $appels, 'brut' => ['f' => 'openai', 'items' => $brut]]];
    }

    /** Les messages communs au format de l'API Responses. */
    public static function entree(array $messages): array
    {
        $in = [];
        foreach ($messages as $m) {
            if ($m['role'] === 'user') {
                $c = [];
                foreach (Cerveau::blocs($m['contenu']) as $b) {
                    $c[] = match ($b['type']) {
                        'image' => ['type' => 'input_image', 'image_url' => 'data:'.$b['mime'].';base64,'.$b['data'], 'detail' => 'auto'],
                        'pdf' => ['type' => 'input_file', 'filename' => (string) ($b['nom'] ?? 'document.pdf'), 'file_data' => 'data:application/pdf;base64,'.$b['data']],
                        default => ['type' => 'input_text', 'text' => (string) $b['texte']],
                    };
                }
                $in[] = ['role' => 'user', 'content' => $c];
            } elseif ($m['role'] === 'assistant') {
                if (($m['brut']['f'] ?? '') === 'openai' && ! empty($m['brut']['items'])) {
                    array_push($in, ...$m['brut']['items']);
                    continue;
                }
                if (trim((string) $m['texte']) !== '') {
                    $in[] = ['role' => 'assistant', 'content' => (string) $m['texte']];
                }
                foreach ($m['appels'] ?? [] as $a) {
                    $in[] = ['type' => 'function_call', 'call_id' => (string) $a['id'], 'name' => (string) $a['nom'],
                        'arguments' => json_encode($a['args'] ?: new \stdClass, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
                }
            } elseif ($m['role'] === 'outil') {
                $in[] = ['type' => 'function_call_output', 'call_id' => (string) $m['id'], 'output' => (string) $m['sortie']];
            }
        }

        return $in;
    }
}
