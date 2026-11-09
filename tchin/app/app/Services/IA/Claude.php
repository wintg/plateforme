<?php

namespace App\Services\IA;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Messages\InputJSONDelta;
use Anthropic\Messages\RawContentBlockDeltaEvent;
use Anthropic\Messages\RawContentBlockStartEvent;
use Anthropic\Messages\RawContentBlockStopEvent;
use Anthropic\Messages\RawMessageDeltaEvent;
use Anthropic\Messages\RawMessageStartEvent;
use Anthropic\Messages\SignatureDelta;
use Anthropic\Messages\TextDelta;
use Anthropic\Messages\ThinkingDelta;
use App\Services\LetouArrete;

/**
 * Claude (API Messages, SDK officiel anthropic-ai/sdk) pour Letou (9 nov. 2026). Toujours en flux (pas de délai
 * dépassé sur une longue réponse) ; réflexion adaptative, profondeur réglée par l'effort ; le raisonnement signé de
 * la réponse en cours lui est rendu tel quel entre deux outils. Un refus (stop_reason « refusal ») passe la main à
 * une autre intelligence (Cerveau), qui joue le rôle de la solution de repli.
 */
class Claude
{
    public static function repondre(array $q, string $cle): array
    {
        $client = new Client(apiKey: $cle, requestOptions: ['maxRetries' => 1, 'timeout' => 180]);
        $flux = isset($q['flux']) && is_callable($q['flux']) ? $q['flux'] : null;
        $outils = array_map(fn ($o) => array_filter([
            'name' => $o['name'], 'description' => $o['description'], 'inputSchema' => self::schema($o['parameters']),
        ]), (array) ($q['outils'] ?? []));
        $systeme = (string) ($q['systeme'] ?? '');
        if (! empty($q['json'])) {
            $systeme .= "\nRÉPONDS UNIQUEMENT PAR UN OBJET JSON VALIDE, sans texte autour ni bloc de code.";
        }
        $params = [
            'maxTokens' => max(16000, (int) ($q['max'] ?? 0) + 8000),
            'messages' => self::messages($q['messages']),
            'model' => (string) $q['modele'],
            'system' => $systeme,
            'outputConfig' => ['effort' => self::effort((string) ($q['effort'] ?? 'medium'))],
            'thinking' => ['type' => 'adaptive'] + (! empty($q['pensees']) ? ['display' => 'summarized'] : []),
            // Le préfixe (outils, consignes, discussion) se garde en cache : les tours suivants coûtent moins.
            'cacheControl' => ['type' => 'ephemeral'],
        ] + ($outils ? ['tools' => $outils] : []);

        for ($essai = 0; ; $essai++) {
            $blocs = [];
            $jetons = [0, 0];
            $arret = null;
            $emis = false;
            try {
                $stream = $client->messages->createStream(...$params);
                foreach ($stream as $ev) {
                    if ($ev instanceof RawMessageStartEvent) {
                        $u = $ev->message->usage;
                        $jetons[0] = (int) ($u->inputTokens ?? 0) + (int) ($u->cacheReadInputTokens ?? 0) + (int) ($u->cacheCreationInputTokens ?? 0);
                    } elseif ($ev instanceof RawContentBlockStartEvent) {
                        $b = $ev->contentBlock;
                        $blocs[$ev->index] = match ($b->type) {
                            'text' => ['type' => 'text', 'text' => ''],
                            'thinking' => ['type' => 'thinking', 'thinking' => '', 'signature' => ''],
                            'redacted_thinking' => ['type' => 'redacted_thinking', 'data' => (string) ($b->data ?? '')],
                            'tool_use' => ['type' => 'tool_use', 'id' => (string) $b->id, 'name' => (string) $b->name, 'json' => ''],
                            default => ['type' => 'autre'],
                        };
                        if ($b->type === 'tool_use' && $flux) {
                            $flux(['t' => 'outil', 'nom' => (string) $b->name]);
                        }
                    } elseif ($ev instanceof RawContentBlockDeltaEvent && isset($blocs[$ev->index])) {
                        $d = $ev->delta;
                        if ($d instanceof TextDelta) {
                            $blocs[$ev->index]['text'] .= $d->text;
                            if ($flux) {
                                $flux(['t' => 'texte', 'd' => $d->text]);
                                $emis = true;
                            }
                        } elseif ($d instanceof ThinkingDelta) {
                            $blocs[$ev->index]['thinking'] .= $d->thinking;
                        } elseif ($d instanceof SignatureDelta) {
                            $blocs[$ev->index]['signature'] .= $d->signature;
                        } elseif ($d instanceof InputJSONDelta) {
                            $blocs[$ev->index]['json'] .= $d->partialJSON;
                        }
                    } elseif ($ev instanceof RawContentBlockStopEvent) {
                        // rien : le bloc est fini, il est lu à la fin
                    } elseif ($ev instanceof RawMessageDeltaEvent) {
                        $arret = $ev->delta->stopReason;
                        $jetons[1] = (int) ($ev->usage->outputTokens ?? 0);
                    }
                    if ($flux && connection_aborted()) {
                        throw new LetouArrete;
                    }
                }
                break;
            } catch (LetouArrete $e) {
                throw $e;
            } catch (APIStatusException $e) {
                $texte = (string) ($e->getAPIMessage() ?? $e->getMessage());
                // Un raisonnement signé que Claude ne reconnaît plus (lié à une autre version de la discussion) : une fois de plus, sans lui.
                if ($essai === 0 && ! $emis && (int) ($e->status ?? 0) === 400 && str_contains($texte, 'thinking') && (str_contains($texte, 'signature') || str_contains($texte, 'bound'))) {
                    $params['messages'] = self::sansPensees($params['messages']);
                    continue;
                }
                $type = (string) ($e->getType() ?? '');
                $genre = $type === 'billing_error' ? 'credit' : PanneIA::genreDe((int) ($e->status ?? 0), $type.' '.$texte);
                if ($type === 'overloaded_error' || $type === 'api_error') {
                    $genre = 'panne';
                }
                throw new PanneIA('claude', $genre, $type.' : '.$texte, $e->status);
            } catch (APIConnectionException $e) {
                throw new PanneIA('claude', 'panne', $e->getMessage());
            }
        }
        if ($arret === 'refusal') {
            throw new PanneIA('claude', 'refus', 'Claude a refusé de répondre.');
        }
        if ($arret === null && ! $blocs) {
            throw new PanneIA('claude', 'panne', 'Réponse coupée.');
        }

        ksort($blocs);
        $texte = '';
        $appels = [];
        $pensees = [];
        $brut = [];
        foreach ($blocs as $b) {
            if ($b['type'] === 'text') {
                $texte .= $b['text'];
                $brut[] = ['type' => 'text', 'text' => $b['text']];
            } elseif ($b['type'] === 'thinking') {
                if (trim($b['thinking']) !== '') {
                    $pensees[] = $b['thinking'];
                }
                $brut[] = ['type' => 'thinking', 'thinking' => $b['thinking'], 'signature' => $b['signature']];
            } elseif ($b['type'] === 'redacted_thinking') {
                $brut[] = ['type' => 'redacted_thinking', 'data' => $b['data']];
            } elseif ($b['type'] === 'tool_use') {
                $args = json_decode($b['json'] !== '' ? $b['json'] : '{}', true);
                $args = is_array($args) ? $args : [];
                $appels[] = ['id' => $b['id'], 'nom' => $b['name'], 'args' => $args];
                $brut[] = ['type' => 'tool_use', 'id' => $b['id'], 'name' => $b['name'], 'input' => $args];
            }
        }

        return ['texte' => $texte, 'appels' => $appels, 'pensees' => $pensees, 'jetons' => $jetons,
            'assistant' => ['role' => 'assistant', 'texte' => $texte, 'appels' => $appels, 'brut' => ['f' => 'claude', 'blocs' => $brut]]];
    }

    /** Les messages sans raisonnement signé (thinking, redacted_thinking) dans les réponses de Claude. */
    private static function sansPensees(array $messages): array
    {
        foreach ($messages as $i => $m) {
            if (($m['role'] ?? '') === 'assistant' && is_array($m['content'] ?? null)) {
                $messages[$i]['content'] = array_values(array_filter($m['content'], fn ($b) => ! in_array($b['type'] ?? '', ['thinking', 'redacted_thinking'], true)));
                if (! $messages[$i]['content']) {
                    $messages[$i]['content'] = [['type' => 'text', 'text' => '…']];
                }
            }
        }

        return $messages;
    }

    private static function effort(string $e): string
    {
        return in_array($e, ['low', 'medium', 'high', 'xhigh', 'max'], true) ? $e : 'low'; // « minimal » n'existe pas chez Claude
    }

    /** Le schéma des paramètres d'un outil (un objet ; sans propriété, sans « properties »). */
    private static function schema(array $p): array
    {
        $s = ['type' => 'object'];
        $props = $p['properties'] ?? [];
        if ($props instanceof \stdClass) {
            $props = (array) $props;
        }
        if ($props) {
            $s['properties'] = $props;
        }
        if (! empty($p['required'])) {
            $s['required'] = array_values($p['required']);
        }

        return $s;
    }

    /** Un identifiant d'outil accepté par Claude (lettres, chiffres, « _ » et « - »). */
    private static function id(string $id): string
    {
        $id = preg_replace('/[^A-Za-z0-9_-]/', '_', $id);

        return $id !== '' ? $id : 'appel_'.substr(md5((string) microtime(true)), 0, 10);
    }

    /** Les messages communs au format de l'API Messages : rôles alternés, d'abord le marchand. */
    public static function messages(array $messages): array
    {
        $out = [];
        $ajouter = function (string $role, array $blocs) use (&$out) {
            if (! $blocs) {
                return;
            }
            $n = count($out);
            if ($n && $out[$n - 1]['role'] === $role) {
                $out[$n - 1]['content'] = array_merge($out[$n - 1]['content'], $blocs);
            } else {
                $out[] = ['role' => $role, 'content' => $blocs];
            }
        };
        foreach ($messages as $m) {
            if ($m['role'] === 'user') {
                $fichiers = [];
                $textes = [];
                foreach (Cerveau::blocs($m['contenu']) as $b) {
                    if ($b['type'] === 'image') {
                        $fichiers[] = ['type' => 'image', 'source' => ['type' => 'base64', 'mediaType' => $b['mime'], 'data' => $b['data']]];
                    } elseif ($b['type'] === 'pdf') {
                        $fichiers[] = ['type' => 'document', 'source' => ['type' => 'base64', 'mediaType' => 'application/pdf', 'data' => $b['data']]];
                    } elseif (trim((string) $b['texte']) !== '') {
                        $textes[] = ['type' => 'text', 'text' => (string) $b['texte']];
                    }
                }
                $ajouter('user', array_merge($fichiers, $textes)); // les fichiers avant le texte
            } elseif ($m['role'] === 'assistant') {
                if (($m['brut']['f'] ?? '') === 'claude' && ! empty($m['brut']['blocs'])) {
                    // Rendu tel quel (raisonnement signé compris) ; un outil sans paramètre garde un objet vide.
                    $ajouter('assistant', array_map(fn ($b) => $b['type'] === 'tool_use' && empty($b['input']) ? ['input' => new \stdClass] + $b : $b, $m['brut']['blocs']));
                    continue;
                }
                $blocs = trim((string) $m['texte']) !== '' ? [['type' => 'text', 'text' => (string) $m['texte']]] : [];
                foreach ($m['appels'] ?? [] as $a) {
                    $blocs[] = ['type' => 'tool_use', 'id' => self::id((string) $a['id']), 'name' => (string) $a['nom'], 'input' => $a['args'] ?: new \stdClass];
                }
                $ajouter('assistant', $blocs);
            } elseif ($m['role'] === 'outil') {
                $ajouter('user', [['type' => 'tool_result', 'toolUseID' => self::id((string) $m['id']), 'content' => (string) $m['sortie'] !== '' ? (string) $m['sortie'] : '(vide)']]);
            }
        }
        // La discussion commence par le marchand ; les résultats d'outils restent en tête de leur message.
        if ($out && $out[0]['role'] !== 'user') {
            array_unshift($out, ['role' => 'user', 'content' => [['type' => 'text', 'text' => '(suite de la discussion)']]]);
        }
        foreach ($out as $i => $m) {
            if ($m['role'] === 'user') {
                usort($out[$i]['content'], fn ($a, $b) => ($b['type'] === 'tool_result') <=> ($a['type'] === 'tool_result'));
            }
        }

        return $out;
    }
}
