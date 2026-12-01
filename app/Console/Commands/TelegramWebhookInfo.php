<?php

namespace App\Console\Commands;

use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * php artisan telegram:webhook-info: checks the bot token (getMe) and shows the registered webhook
 * (getWebhookInfo). Prints only the bot username, whether the token is valid, the webhook URL,
 * pending_update_count, last_error_date and last_error_message. The token is never printed or logged.
 */
class TelegramWebhookInfo extends Command
{
    protected $signature = 'telegram:webhook-info';

    protected $description = 'Show the bot username, whether the token is valid, and the registered webhook (no secrets printed)';

    public function handle(TelegramService $telegram): int
    {
        if (blank(config('services.telegram.bot_token'))) {
            $this->error('TELEGRAM_BOT_TOKEN is not set in .env (then run php artisan config:clear).');

            return self::FAILURE;
        }

        $bot = $telegram->botInfo();
        $hook = $bot === null ? null : $telegram->webhookInfo();
        $lastError = $hook['last_error_date'] ?? null;

        $this->table(['Item', 'Value'], [
            ['Bot username', isset($bot['username']) ? '@'.$bot['username'] : '-'],
            ['Token valid', $bot === null ? 'no' : 'yes'],
            ['Webhook URL', $this->text($hook['url'] ?? null, 'none registered')],
            ['pending_update_count', (string) ($hook['pending_update_count'] ?? '-')],
            ['last_error_date', is_int($lastError) ? Carbon::createFromTimestamp($lastError, config('app.timezone'))->format('Y-m-d H:i:s T') : '-'],
            ['last_error_message', $this->text($hook['last_error_message'] ?? null, '-')],
        ]);

        if ($bot === null) {
            $this->error('Telegram did not accept the token (or could not be reached). Check TELEGRAM_BOT_TOKEN.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function text(mixed $value, string $empty): string
    {
        return is_string($value) && $value !== '' ? $value : $empty;
    }
}
