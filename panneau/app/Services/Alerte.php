<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Les alertes Telegram du panneau (groupe WINTG ALERT, @wintg_alert_bot) : connexions, blocages, comptes.
 * Envoyées après la réponse : la page n'attend jamais Telegram.
 */
class Alerte
{
    public static function envoyer(string $html): void
    {
        $jeton = (string) config('services.telegram.token');
        $groupe = (string) config('services.telegram.chat');
        if ($jeton === '' || $groupe === '') {
            return;
        }

        $envoi = function () use ($jeton, $groupe, $html) {
            try {
                Http::timeout(6)->asForm()->post("https://api.telegram.org/bot{$jeton}/sendMessage", [
                    'chat_id' => $groupe,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => 'true',
                    'text' => "🛡️ <b>Panneau wintg.org</b>\n".$html,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Alerte Telegram non envoyée : '.$e->getMessage());
            }
        };

        app()->runningUnitTests() ? $envoi() : app()->terminating($envoi);
    }

    /** Un texte sûr pour le HTML de Telegram. */
    public static function e(?string $texte): string
    {
        return htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
