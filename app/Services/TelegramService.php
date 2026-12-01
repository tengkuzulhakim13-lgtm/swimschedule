<?php

namespace App\Services;

use App\Services\Messaging\MessageSender;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The Telegram Bot API through Laravel's Http facade (no SDK). Sends messages for the
 * MessageSender interface and registers the webhook (telegram:set-webhook).
 *
 * The bot token is part of every request URL, so nothing here ever logs or rethrows a
 * request, a URL or an exception message. Failures are reported as false, with only the
 * HTTP status and Telegram's numeric error code in the log; message text is never logged.
 */
class TelegramService implements MessageSender
{
    public function send(string $chatId, string $text): bool
    {
        return $this->call('sendMessage', [
            'chat_id' => $chatId,
            'text' => $text,
            'disable_web_page_preview' => true,
        ]);
    }

    /** Points the bot's webhook at $url; Telegram then sends $secret in X-Telegram-Bot-Api-Secret-Token. */
    public function setWebhook(string $url, string $secret): bool
    {
        return $this->call('setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            'allowed_updates' => ['message'],
        ]);
    }

    /** The bot itself (getMe: id, username, ...), or null when the token is missing or not accepted. */
    public function botInfo(): ?array
    {
        return $this->fetch('getMe', []);
    }

    /** The registered webhook (getWebhookInfo: url, pending_update_count, last_error_*), or null on failure. */
    public function webhookInfo(): ?array
    {
        return $this->fetch('getWebhookInfo', []);
    }

    /** @param  array<string, mixed>  $payload */
    private function call(string $method, array $payload): bool
    {
        return $this->fetch($method, $payload) !== null;
    }

    /**
     * One Bot API call. Returns Telegram's "result" (an empty array when it is not an object), or null
     * for any failure. Never logs or rethrows anything that could carry the token.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function fetch(string $method, array $payload): ?array
    {
        $token = config('services.telegram.bot_token');

        if (blank($token)) {
            return null;
        }

        try {
            $response = Http::baseUrl(config('services.telegram.api_base'))
                ->timeout(config('services.telegram.timeout'))
                ->asJson()
                ->post("/bot{$token}/{$method}", $payload);
        } catch (Throwable) {
            Log::warning('Telegram API call failed', ['method' => $method, 'reason' => 'connection']);

            return null;
        }

        if ($response->successful() && $response->json('ok') === true) {
            $result = $response->json('result');

            return is_array($result) ? $result : [];
        }

        Log::warning('Telegram API call failed', [
            'method' => $method,
            'status' => $response->status(),
            'error_code' => $response->json('error_code'),
        ]);

        return null;
    }
}
