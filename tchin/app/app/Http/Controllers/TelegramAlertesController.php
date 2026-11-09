<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\TelegramAlertes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Le webhook du groupe d'alertes (@wintg_alert_bot, 9 nov. 2026) : la commande /vider. Telegram signe chaque appel
 * (en-tête X-Telegram-Bot-Api-Secret-Token) ; on répond tout de suite et on travaille après la réponse.
 */
class TelegramAlertesController extends Controller
{
    public function recevoir(Request $request)
    {
        $secret = Setting::getSecret('telegram_alertes_secret');
        if (! $secret || ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))) {
            abort(403);
        }
        $maj = (array) $request->json()->all();
        $id = (int) ($maj['update_id'] ?? 0);
        if ($id && Cache::add('tg-alertes:'.$id, 1, now()->addDay())) {
            app()->terminating(function () use ($maj) {
                @set_time_limit(300);
                ignore_user_abort(true);
                try {
                    TelegramAlertes::traiter($maj);
                } catch (\Throwable $e) {
                    Log::warning('telegram.alertes', ['erreur' => Str::limit($e->getMessage(), 300)]);
                }
            });
        }

        return response()->json(['ok' => true]);
    }
}
