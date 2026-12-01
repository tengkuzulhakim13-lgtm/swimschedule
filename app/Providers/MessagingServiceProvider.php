<?php

namespace App\Providers;

use App\Services\Messaging\DevInboxSender;
use App\Services\Messaging\MessageSender;
use App\Services\TelegramService;
use Illuminate\Support\ServiceProvider;

/**
 * Chooses the message sender from config('services.telegram'):
 * no token -> dev inbox (the app keeps working); sender "dev" -> dev inbox;
 * sender "telegram" -> Telegram (also locally, for the real test);
 * sender "auto" -> Telegram unless the app runs locally.
 */
class MessagingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MessageSender::class, fn ($app) => $app->make($this->senderClass()));
    }

    /** @return class-string<MessageSender> */
    private function senderClass(): string
    {
        $config = config('services.telegram');

        return match (true) {
            blank($config['bot_token'] ?? null) => DevInboxSender::class,
            ($config['sender'] ?? 'auto') === 'telegram' => TelegramService::class,
            ($config['sender'] ?? 'auto') === 'dev' => DevInboxSender::class,
            default => $this->app->isLocal() ? DevInboxSender::class : TelegramService::class,
        };
    }
}
