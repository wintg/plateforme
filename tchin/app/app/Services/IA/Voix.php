<?php

namespace App\Services\IA;

use App\Services\Letou;
use App\Services\LetouAgent;
use App\Services\VoixEleven;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * La voix de Letou (9 nov. 2026), sans jamais rester muet :
 *  - lire une réponse : la voix clonée (ElevenLabs), sinon la voix de l'intelligence qui a répondu (OpenAI ou Gemini ;
 *    Claude n'a pas de voix), sinon l'autre ; si aucune ne lit, la page lit avec la voix du navigateur ;
 *  - le live : la voix clonée phrase par phrase, sinon la voix d'OpenAI (le live passe déjà par OpenAI) ;
 *  - écouter une note (dictée) : OpenAI, sinon Gemini.
 * Une voix qui n'a plus de crédit est écartée un moment et l'équipe est prévenue (Cerveau::noter).
 */
class Voix
{
    /** [audio, extension] d'une réponse lue. Lève \DomainException si aucune voix ne répond. */
    public static function lire(string $texte, int $userId, ?string $fournisseur = null): array
    {
        if (VoixEleven::pret()) {
            try {
                $t = Str::limit($texte, 2500, '…');
                VoixEleven::compter($userId, mb_strlen($t));

                return [VoixEleven::mp3($t), 'mp3'];
            } catch (\Throwable $e) {
                Log::info('voix.eleven', ['erreur' => Str::limit($e->getMessage(), 200)]);
            }
        }
        // La voix de l'intelligence qui a répondu d'abord, puis l'autre.
        $ordre = $fournisseur === 'gemini' ? ['gemini', 'openai'] : ['openai', 'gemini'];
        foreach ($ordre as $f) {
            if (! Cerveau::actif($f) || Cerveau::enPanne($f)) {
                continue;
            }
            try {
                return $f === 'openai' ? [self::openai($texte), 'mp3'] : [self::gemini($texte), 'wav'];
            } catch (PanneIA $e) {
                Cerveau::noter($e);
            } catch (\Throwable $e) {
                Log::info('voix.'.$f, ['erreur' => Str::limit($e->getMessage(), 200)]);
            }
        }

        throw new \DomainException('La lecture n’est pas disponible pour le moment.');
    }

    /** La voix d'OpenAI (gpt-4o-mini-tts), en MP3. */
    public static function openai(string $texte, bool $flux = false): string|\Psr\Http\Message\StreamInterface
    {
        $r = Http::withToken((string) Letou::cle())->timeout(60)->withOptions($flux ? ['stream' => true] : [])->post('https://api.openai.com/v1/audio/speech', [
            'model' => 'gpt-4o-mini-tts', 'voice' => LetouAgent::voix(), 'input' => Str::limit($texte, 3800, '…'), 'response_format' => 'mp3',
            'instructions' => 'Parle en français, voix chaleureuse et posée, débit naturel ; lis les montants en francs CFA.',
        ]);
        if (! $r->successful()) {
            throw new PanneIA('openai', PanneIA::genreDe($r->status(), (string) $r->body()), (string) $r->body(), $r->status());
        }

        return $flux ? $r->toPsrResponse()->getBody() : $r->body();
    }

    /** La voix de Gemini (modèle TTS), en WAV (Gemini rend du PCM 16 bits, 24 kHz, mono). */
    public static function gemini(string $texte): string
    {
        $modele = (string) (\App\Models\Setting::get('ia_gemini_voix') ?: 'gemini-3.8-flash-lite-tts');
        $r = Http::withHeaders(['x-goog-api-key' => (string) Cerveau::cle('gemini')])->timeout(90)->acceptJson()
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.$modele.':generateContent', [
                'contents' => [['parts' => [['text' => 'Lis ce texte en français, d’une voix chaleureuse et posée, débit naturel : '.Str::limit($texte, 3000, '…')]]]],
                'generationConfig' => ['responseModalities' => ['AUDIO'], 'speechConfig' => ['voiceConfig' => ['prebuiltVoiceConfig' => ['voiceName' => 'Charon']]]],
            ]);
        if (! $r->successful()) {
            throw new PanneIA('gemini', PanneIA::genreDe($r->status(), (string) $r->body()), (string) $r->body(), $r->status());
        }
        $part = collect($r->json('candidates.0.content.parts') ?? [])->first(fn ($p) => isset($p['inlineData']['data']));
        if (! $part) {
            throw new PanneIA('gemini', 'panne', 'Pas d’audio rendu.');
        }
        $pcm = base64_decode((string) $part['inlineData']['data']);
        $taux = preg_match('/rate=(\d+)/', (string) ($part['inlineData']['mimeType'] ?? ''), $m) ? (int) $m[1] : 24000;

        return self::wav($pcm, $taux);
    }

    /** Un en-tête WAV autour de PCM 16 bits mono. */
    private static function wav(string $pcm, int $taux): string
    {
        $n = strlen($pcm);

        return 'RIFF'.pack('V', 36 + $n).'WAVE'.'fmt '.pack('VvvVVvv', 16, 1, 1, $taux, $taux * 2, 2, 16).'data'.pack('V', $n).$pcm;
    }

    /** Une phrase du live : la voix clonée, sinon la voix d'OpenAI. [flux MP3]. Lève \DomainException. */
    public static function live(string $texte, string $avant, int $userId): \Psr\Http\Message\StreamInterface
    {
        if (VoixEleven::pret()) {
            try {
                VoixEleven::compter($userId, mb_strlen($texte));

                return VoixEleven::flux($texte, $avant);
            } catch (\Throwable $e) {
                Log::info('voix.eleven.live', ['erreur' => Str::limit($e->getMessage(), 200)]);
            }
        }
        if (Cerveau::actif('openai') && ! Cerveau::enPanne('openai')) {
            try {
                return self::openai($texte, true);
            } catch (PanneIA $e) {
                Cerveau::noter($e);
            } catch (\Throwable $e) {
            }
        }

        throw new \DomainException('La voix n’est pas disponible.');
    }

    /** Une note vocale en texte : OpenAI, sinon Gemini. Lève \DomainException. */
    public static function transcrire(UploadedFile $f): string
    {
        if (Cerveau::actif('openai') && ! Cerveau::enPanne('openai')) {
            $r = Http::withToken((string) Letou::cle())->timeout(60)
                ->attach('file', fopen($f->getRealPath(), 'r'), 'note.'.($f->getClientOriginalExtension() ?: 'webm'))
                ->post('https://api.openai.com/v1/audio/transcriptions', ['model' => LetouAgent::modeleVoix(), 'language' => 'fr', 'prompt' => LetouAgent::VOCABULAIRE, 'response_format' => 'json']);
            if ($r->successful()) {
                return (string) $r->json('text');
            }
            Log::warning('letou.dictee', ['status' => $r->status(), 'corps' => Str::limit($r->body(), 300)]);
            Cerveau::noter(new PanneIA('openai', PanneIA::genreDe($r->status(), (string) $r->body()), (string) $r->body(), $r->status()));
        }
        if (Cerveau::actif('gemini') && ! Cerveau::enPanne('gemini')) {
            $mime = (string) ($f->getMimeType() ?: 'audio/webm');
            $mime = str_starts_with($mime, 'video/') ? 'audio/'.Str::after($mime, '/') : $mime; // une note webm se lit comme de l'audio
            $r = Http::withHeaders(['x-goog-api-key' => (string) Cerveau::cle('gemini')])->timeout(90)->acceptJson()
                ->post('https://generativelanguage.googleapis.com/v1beta/models/'.Cerveau::modele('gemini', 'rapide').':generateContent', [
                    'contents' => [['parts' => [
                        ['inlineData' => ['mimeType' => $mime, 'data' => base64_encode((string) file_get_contents($f->getRealPath()))]],
                        ['text' => 'Écris mot pour mot ce qui est dit dans cet audio, en français. Vocabulaire possible : '.LetouAgent::VOCABULAIRE.' Rends seulement le texte entendu, sans commentaire.'],
                    ]]],
                    'generationConfig' => ['thinkingConfig' => ['thinkingLevel' => 'minimal'], 'maxOutputTokens' => 3000],
                ]);
            if ($r->successful()) {
                $t = collect($r->json('candidates.0.content.parts') ?? [])->reject(fn ($p) => ! empty($p['thought']))->pluck('text')->implode('');
                if (trim($t) !== '') {
                    return $t;
                }
            } else {
                Log::warning('letou.dictee.gemini', ['status' => $r->status(), 'corps' => Str::limit($r->body(), 300)]);
                Cerveau::noter(new PanneIA('gemini', PanneIA::genreDe($r->status(), (string) $r->body()), (string) $r->body(), $r->status()));
            }
        }

        throw new \DomainException('Je n’ai pas pu écouter cette note. Réessayez.');
    }
}
