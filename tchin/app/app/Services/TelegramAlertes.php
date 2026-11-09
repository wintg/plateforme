<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Les commandes du groupe d'alertes « WINTG ALERT » (@wintg_alert_bot), 9 nov. 2026.
 *
 * /vider : un administrateur du groupe demande d'effacer la discussion ; le bot demande confirmation (boutons), puis
 * efface tout ce que Telegram lui permet. Limite de Telegram (vérifiée le 9 nov.) : un bot, même administrateur, ne
 * peut effacer que les messages de moins de 48 h (« message can't be deleted » au-delà). Les numéros des messages d'un
 * supergroupe se suivent : on efface par lots de 100 en remontant depuis la confirmation ; deleteMessages saute ce
 * qu'il ne peut pas effacer.
 */
class TelegramAlertes
{
    /** Combien de numéros on remonte au plus (largement plus que 48 h d'alertes). */
    private const PORTEE = 5000;

    public static function token(): ?string
    {
        $t = trim((string) Setting::getSecret('telegram_bot_token'));

        return $t !== '' ? $t : null;
    }

    public static function groupe(): string
    {
        return (string) Setting::get('telegram_chat_id');
    }

    public static function api(string $methode, array $p = []): array
    {
        $t = self::token();
        if (! $t) {
            return ['ok' => false];
        }
        try {
            return (array) Http::timeout(20)->asJson()->post('https://api.telegram.org/bot'.$t.'/'.$methode, $p)->json();
        } catch (\Throwable $e) {
            Log::warning('telegram.alertes', ['methode' => $methode, 'erreur' => Str::limit($e->getMessage(), 200)]);

            return ['ok' => false];
        }
    }

    /** Le webhook signé et la commande dans le menu « / » du groupe. */
    public static function installer(): array
    {
        $secret = Setting::getSecret('telegram_alertes_secret');
        if (! $secret) {
            $secret = Str::random(48);
            Setting::putSecret('telegram_alertes_secret', $secret);
        }
        $w = self::api('setWebhook', ['url' => route('telegram.alertes'), 'secret_token' => $secret,
            'allowed_updates' => ['message', 'callback_query'], 'drop_pending_updates' => true, 'max_connections' => 5]);
        $c = self::api('setMyCommands', ['commands' => [['command' => 'vider', 'description' => 'Effacer les messages du groupe (moins de 48 h)']],
            'scope' => ['type' => 'chat_administrators', 'chat_id' => self::groupe()]]);

        return ['webhook' => (bool) ($w['ok'] ?? false), 'commandes' => (bool) ($c['ok'] ?? false), 'detail' => $w['description'] ?? ''];
    }

    /** Une mise à jour reçue du groupe. */
    public static function traiter(array $maj): void
    {
        $groupe = self::groupe();
        if (isset($maj['message'])) {
            $m = $maj['message'];
            $texte = trim((string) ($m['text'] ?? ''));
            if ((string) ($m['chat']['id'] ?? '') !== $groupe || ! preg_match('#^/(vider|effacer|nettoyer)(@\w+)?(\s|$)#i', $texte)) {
                return;
            }
            if (! self::admin((int) ($m['from']['id'] ?? 0))) {
                self::api('sendMessage', ['chat_id' => $groupe, 'reply_to_message_id' => $m['message_id'], 'text' => 'Seuls les administrateurs du groupe peuvent vider la discussion.']);

                return;
            }
            self::api('sendMessage', ['chat_id' => $groupe, 'parse_mode' => 'HTML',
                'text' => "🗑️ <b>Vider la discussion ?</b>\nTous les messages de moins de 48 h seront effacés. Les plus anciens, Telegram ne permet pas à un bot de les effacer.",
                'reply_markup' => ['inline_keyboard' => [[['text' => 'Oui, tout effacer', 'callback_data' => 'vider:oui'], ['text' => 'Annuler', 'callback_data' => 'vider:non']]]]]);

            return;
        }
        if (isset($maj['callback_query'])) {
            $q = $maj['callback_query'];
            $m = $q['message'] ?? [];
            if ((string) ($m['chat']['id'] ?? '') !== $groupe || ! in_array($q['data'] ?? '', ['vider:oui', 'vider:non'], true)) {
                return;
            }
            if (! self::admin((int) ($q['from']['id'] ?? 0))) {
                self::api('answerCallbackQuery', ['callback_query_id' => $q['id'], 'text' => 'Réservé aux administrateurs du groupe.', 'show_alert' => true]);

                return;
            }
            if ($q['data'] === 'vider:non') {
                self::api('answerCallbackQuery', ['callback_query_id' => $q['id'], 'text' => 'Rien n’a été effacé.']);
                self::api('deleteMessage', ['chat_id' => $groupe, 'message_id' => $m['message_id']]);

                return;
            }
            self::api('answerCallbackQuery', ['callback_query_id' => $q['id'], 'text' => 'J’efface…']);
            $n = self::vider((int) $m['message_id']);
            self::api('sendMessage', ['chat_id' => $groupe, 'text' => '🧹 Discussion vidée'.($n ? '' : ' (rien à effacer)').'. Les messages de plus de 48 h restent : Telegram ne laisse pas un bot les effacer.']);
            Log::info('telegram.alertes.vider', ['par' => $q['from']['id'] ?? null, 'jusqua' => $m['message_id']]);
        }
    }

    /** Efface du numéro $depuis en remontant, par lots de 100. Rend le nombre de lots acceptés. */
    public static function vider(int $depuis): int
    {
        $ok = 0;
        for ($haut = $depuis; $haut > 0 && $haut > $depuis - self::PORTEE; $haut -= 100) {
            $ids = range($haut, max(1, $haut - 99));
            $r = self::api('deleteMessages', ['chat_id' => self::groupe(), 'message_ids' => $ids]);
            if (! empty($r['ok'])) {
                $ok++;
            } elseif ((int) ($r['parameters']['retry_after'] ?? 0) > 0) {
                sleep(min(10, (int) $r['parameters']['retry_after']));
                $haut += 100; // le même lot, après la pause demandée par Telegram
            }
        }

        return $ok;
    }

    /** La personne est-elle administratrice (ou créatrice) du groupe ? */
    private static function admin(int $id): bool
    {
        if (! $id) {
            return false;
        }
        $r = self::api('getChatMember', ['chat_id' => self::groupe(), 'user_id' => $id]);

        return in_array($r['result']['status'] ?? '', ['creator', 'administrator'], true);
    }
}
