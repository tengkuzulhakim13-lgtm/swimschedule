<?php

namespace App\Services\Messaging;

/**
 * Sends a text message to a Telegram chat (OTP codes, link confirmations, reset codes,
 * reminders). Locally it goes to the dev inbox; Phase J adds the Telegram sender.
 * Implementations must never write message contents to the log.
 */
interface MessageSender
{
    public function send(string $chatId, string $text): void;
}
