<?php

namespace App\Providers;

use App\Services\Messaging\DevInboxSender;
use App\Services\Messaging\MessageSender;
use Illuminate\Support\ServiceProvider;

/** Chooses the message sender. Until the Telegram bot (Phase J), every message goes to the local dev inbox. */
class MessagingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MessageSender::class, DevInboxSender::class);
    }
}
