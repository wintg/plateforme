<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\TelegramAssistant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Le webhook de l'assistance Telegram (@tchin_ia_bot, 4 nov. 2026). Telegram signe chaque appel avec le secret donné
 * à setWebhook (en-tête X-Telegram-Bot-Api-Secret-Token). On répond tout de suite ; Letou travaille après la réponse
 * (une même mise à jour n'est traitée qu'une fois, même si Telegram la renvoie).
 */
class TelegramAssistantController extends Controller
{
    public function recevoir(Request $request)
    {
        $secret = Setting::getSecret('telegram_assistant_secret');
        if (! $secret || ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))) {
            abort(403);
        }
        $maj = (array) $request->json()->all();
        $id = (int) ($maj['update_id'] ?? 0);
        if ($id && Cache::add('tg-maj:'.$id, 1, now()->addDay())) {
            app()->terminating(function () use ($maj) {
                @set_time_limit(300);
                ignore_user_abort(true);
                try {
                    TelegramAssistant::traiter($maj);
                } catch (\Throwable $e) {
                    Log::warning('telegram.assistant', ['erreur' => Str::limit($e->getMessage(), 300)]);
                }
            });
        }

        return response()->json(['ok' => true]);
    }
}
