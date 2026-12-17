<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Services\TelegramBotService;

class TelegramLeer extends Command
{
    protected $signature = 'telegram:leer';
    protected $description = 'Lee mensajes nuevos de Telegram en local sin webhook';

    public function handle(TelegramBotService $bot)
    {
        $token  = config('services.telegram.token');
        $offset = Cache::get('telegram_offset', 0);

        $response = Http::get("https://api.telegram.org/bot{$token}/getUpdates", [
            'offset'  => $offset,
            'timeout' => 5,
        ])->json();

        if (!($response['ok'] ?? false)) {
            $this->error('Error consultando Telegram.');
            return 1;
        }

        foreach ($response['result'] as $update) {
            $offset = $update['update_id'] + 1;
            if (isset($update['message'])) {
                $bot->procesarMensaje($update['message']);
            }
        }

        Cache::put('telegram_offset', $offset);
        $this->info('Mensajes procesados correctamente.');
        return 0;
    }
}