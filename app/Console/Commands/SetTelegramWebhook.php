<?php

namespace App\Console\Commands;

use App\Services\TelegramService;
use Illuminate\Console\Command;

/**
 * Registers the bot's webhook with Telegram: php artisan telegram:set-webhook https://<tunnel-address>
 * The path /webhooks/telegram is added, and TELEGRAM_WEBHOOK_SECRET is sent as Telegram's secret
 * token. The bot token and the secret are read from config and never printed.
 */
class SetTelegramWebhook extends Command
{
    protected $signature = 'telegram:set-webhook {address : Your public https address, for example the tunnel URL}';

    protected $description = 'Point the Telegram bot webhook at <address>/webhooks/telegram (with the secret token)';

    public function handle(TelegramService $telegram): int
    {
        $address = rtrim((string) $this->argument('address'), '/');

        if (! str_starts_with($address, 'https://') || filter_var($address, FILTER_VALIDATE_URL) === false) {
            $this->error('The address must be a public https URL, for example https://example.trycloudflare.com');

            return self::INVALID;
        }

        if (blank(config('services.telegram.bot_token')) || blank(config('services.telegram.webhook_secret'))) {
            $this->error('Set TELEGRAM_BOT_TOKEN and TELEGRAM_WEBHOOK_SECRET in .env first (then run php artisan config:clear).');

            return self::FAILURE;
        }

        if (! preg_match('/^[A-Za-z0-9_-]{1,256}$/', (string) config('services.telegram.webhook_secret'))) {
            $this->error('TELEGRAM_WEBHOOK_SECRET may use only letters, digits, _ and - (Telegram\'s rule).');

            return self::FAILURE;
        }

        $url = $address.'/webhooks/telegram';

        if (! $telegram->setWebhook($url, config('services.telegram.webhook_secret'))) {
            $this->error('Telegram refused the webhook. Check the token and that the address is reachable (see the log for the status code).');

            return self::FAILURE;
        }

        $this->info("Webhook registered: {$url}");

        return self::SUCCESS;
    }
}
