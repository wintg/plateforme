<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class Telegram
{
    protected ?string $token;
    protected ?string $chat;

    public function __construct()
    {
        $this->token = Setting::getSecret('telegram_bot_token');
        $this->chat = Setting::get('telegram_chat_id');
    }

    public function enabled(): bool
    {
        return ! empty($this->token) && ! empty($this->chat);
    }

    public function message(string $text): void
    {
        if (! $this->enabled()) {
            return;
        }
        try {
            Http::asForm()->post($this->api('sendMessage'), [
                'chat_id'    => $this->chat,
                'text'       => $text,
                'parse_mode' => 'HTML',
            ]);
        } catch (\Throwable $e) {
            Log::error('Telegram message: '.$e->getMessage());
        }
    }

    public function photo(string $localPath, string $caption = ''): void
    {
        if (! $this->enabled()) {
            return;
        }
        try {
            $contents = Storage::disk('local')->get($localPath);
            Http::attach('photo', $contents, basename($localPath))
                ->post($this->api('sendPhoto'), [
                    'chat_id' => $this->chat,
                    'caption' => $caption,
                ]);
        } catch (\Throwable $e) {
            Log::error('Telegram photo: '.$e->getMessage());
        }
    }

    protected function api(string $method): string
    {
        return "https://api.telegram.org/bot{$this->token}/{$method}";
    }
}
