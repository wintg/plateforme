<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * La voix de Letou chez ElevenLabs (3 nov. 2026) : la voix clonée de l'équipe (« Samuel assistance » par défaut), Eleven v4
 * Turbo pour le live (temps réel) avec ses balises d'émotion ([laughs], [sighs], [whispers], [pause]…), Eleven v4 pour lire
 * une réponse écrite. La clé reste sur le serveur (Setting chiffré) : le navigateur ne reçoit que l'audio.
 * Plafond par compte et par jour, pour ne pas vider les crédits du mois.
 */
class VoixEleven
{
    public const VOIX_DEFAUT = '2c6MJyIjot0uMgurRnOg'; // « Samuel assistance » (voix clonée)
    public const PLAFOND_JOUR = 6000; // caractères lus par compte et par jour
    private const API = 'https://api.elevenlabs.io/v1/text-to-speech/';

    public static function pret(): bool
    {
        return filled(Setting::getSecret('elevenlabs_cle'));
    }

    public static function voix(): string
    {
        $v = (string) Setting::get('elevenlabs_voix');

        return preg_match('/^[A-Za-z0-9]{16,40}$/', $v) ? $v : self::VOIX_DEFAUT;
    }

    /** Le modèle du live : celui réglé dans l'administration s'il est de la famille v4/v3, sinon v4 Turbo. */
    public static function modeleLive(): string
    {
        $m = (string) Setting::get('elevenlabs_modele');

        return in_array($m, ['eleven_v4_turbo', 'eleven_v4', 'eleven_v3', 'eleven_v3_conversational', 'eleven_flash_v2_5', 'eleven_turbo_v2_5'], true) ? $m : 'eleven_v4_turbo';
    }

    /** Enlève les balises d'émotion pour l'écran (« [laughs] » ne s'affiche pas). */
    public static function sansBalises(string $t): string
    {
        return trim(preg_replace(['/\[[^\]\n]{1,40}\]/u', '/\s{2,}/u'], ['', ' '], $t));
    }

    /** Compte les caractères lus aujourd'hui ; lève une erreur au-delà du plafond. */
    public static function compter(int $userId, int $n): void
    {
        $cle = 'eleven_jour:'.$userId.':'.now()->format('Ymd');
        $deja = (int) Cache::get($cle, 0);
        if ($deja + $n > self::PLAFOND_JOUR) {
            throw new \DomainException('La voix de Letou s’arrête pour aujourd’hui : il continue par écrit.');
        }
        Cache::put($cle, $deja + $n, now()->endOfDay());
    }

    /** Une phrase du live, en flux MP3 (le corps de la réponse se lit au fur et à mesure). */
    public static function flux(string $texte, string $precedent = ''): \Psr\Http\Message\StreamInterface
    {
        $envoyer = fn () => Http::withHeaders(['xi-api-key' => (string) Setting::getSecret('elevenlabs_cle'), 'Accept' => 'audio/mpeg'])
            ->withOptions(['stream' => true])->timeout(30)
            ->post(self::API.self::voix().'/stream?output_format=mp3_44100_64', array_filter([
                'text' => $texte, 'model_id' => self::modeleLive(), 'language_code' => 'fr',
                'previous_text' => $precedent !== '' ? $precedent : null,
                'voice_settings' => ['stability' => 0.45, 'similarity_boost' => 0.8],
            ]));
        $r = $envoyer();
        // Trop de phrases à la fois pour le forfait (429) : un nouvel essai, une demi-seconde plus tard.
        if ($r->status() === 429) {
            usleep(600000);
            $r = $envoyer();
        }
        if (! $r->successful()) {
            throw new \DomainException('La voix de Letou ne répond pas pour le moment.');
        }

        return $r->toPsrResponse()->getBody();
    }

    /** Une réponse écrite lue à voix haute (Eleven v4, meilleure qualité), en MP3 entier. */
    public static function mp3(string $texte): string
    {
        $r = Http::withHeaders(['xi-api-key' => (string) Setting::getSecret('elevenlabs_cle'), 'Accept' => 'audio/mpeg'])->timeout(90)
            ->post(self::API.self::voix().'?output_format=mp3_44100_128', [
                'text' => $texte, 'model_id' => 'eleven_v4', 'language_code' => 'fr',
                'voice_settings' => ['stability' => 0.5, 'similarity_boost' => 0.8],
            ]);
        if (! $r->successful()) {
            throw new \DomainException('La lecture n’est pas disponible pour le moment.');
        }

        return $r->body();
    }
}
