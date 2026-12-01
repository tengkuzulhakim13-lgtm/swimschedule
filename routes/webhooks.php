<?php

use App\Http\Controllers\Webhooks\TelegramWebhookController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

/*
| Inbound webhooks (Phase J). The Telegram webhook is the only inbound endpoint: no CSRF,
| rate limited, and verified by the secret-token header before anything else runs.
*/

Route::post('/webhooks/telegram', TelegramWebhookController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->middleware(['throttle:telegram-webhook', 'telegram.secret'])
    ->name('webhooks.telegram');
