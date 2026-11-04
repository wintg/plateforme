<?php

namespace App\Console\Commands;

use App\Models\TelegramCompte;
use App\Services\TelegramAssistant;
use Illuminate\Console\Command;

/** L'assistance Telegram (4 nov. 2026) : son état, ou la (ré)installation du webhook. Le jeton ne s'affiche jamais. */
class TelegramAssistantCommande extends Command
{
    protected $signature = 'telegram:assistant {action=etat : etat ou installer}';

    protected $description = 'État de l’assistance Telegram (@tchin_ia_bot), ou réinstallation du webhook';

    public function handle(): int
    {
        if (! TelegramAssistant::pret()) {
            $this->warn('Pas de jeton : collez-le dans /wintg/letou (Assistant Telegram).');

            return self::FAILURE;
        }
        if ($this->argument('action') === 'installer') {
            $r = TelegramAssistant::installer();
            $r['ok'] ? $this->info($r['message']) : $this->error($r['message']);

            return $r['ok'] ? self::SUCCESS : self::FAILURE;
        }
        $moi = TelegramAssistant::api('getMe');
        $w = TelegramAssistant::api('getWebhookInfo');
        $this->line('Bot : @'.($moi['result']['username'] ?? '?'));
        $this->line('Webhook : '.(($w['result']['url'] ?? '') ?: 'aucun').' · en attente : '.($w['result']['pending_update_count'] ?? '?'));
        if (! empty($w['result']['last_error_message'])) {
            $this->warn('Dernière erreur : '.$w['result']['last_error_message'].' ('.date('d/m H:i', (int) ($w['result']['last_error_date'] ?? 0)).')');
        }
        $this->line('Discussions : '.TelegramCompte::count().' · comptes reliés : '.TelegramCompte::whereNotNull('user_id')->count()
            .' · actives aujourd’hui : '.TelegramCompte::where('vu_le', '>=', today())->count());

        return self::SUCCESS;
    }
}
