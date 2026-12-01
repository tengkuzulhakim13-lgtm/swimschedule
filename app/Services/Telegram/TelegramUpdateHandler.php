<?php

namespace App\Services\Telegram;

use App\Enums\TelegramLinkOutcome;
use App\Services\Messaging\MessageSender;
use App\Services\TelegramLinkService;
use Illuminate\Support\Facades\Cache;

/**
 * Handles one verified update from the Telegram webhook. Only "/start" or "/start <token>"
 * in a private chat does anything: the token links the account and the chat gets a short
 * reply. The same update_id is handled once (kept for a day), so Telegram's retries change
 * nothing and send no second reply. Neither the token nor the reply text is ever logged.
 */
class TelegramUpdateHandler
{
    private const START = '/^\/start(?:@\w+)?(?:\s+(\S+))?\s*$/';

    public function __construct(
        private readonly TelegramLinkService $links,
        private readonly MessageSender $messages,
    ) {}

    /** @param  array<string, mixed>  $update */
    public function handle(array $update): void
    {
        $message = $update['message'] ?? null;
        $text = is_array($message) ? ($message['text'] ?? null) : null;
        $chatId = is_array($message) ? ($message['chat']['id'] ?? null) : null;

        if (! is_string($text) || ! is_scalar($chatId) || ($message['chat']['type'] ?? null) !== 'private'
            || ! preg_match(self::START, trim($text), $match) || ! is_int($update['update_id'] ?? null)) {
            return;
        }

        if (! Cache::add('telegram:update:'.$update['update_id'], true, now()->addDay())) {
            return; // already handled
        }

        $outcome = isset($match[1])
            ? $this->links->linkByToken($match[1], (string) $chatId)
            : TelegramLinkOutcome::NoToken;

        $this->messages->send((string) $chatId, $outcome->reply());
    }
}
