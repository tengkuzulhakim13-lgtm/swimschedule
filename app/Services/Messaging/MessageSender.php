<?php

namespace App\Services\Messaging;

/**
 * Sends a text message to a Telegram chat (OTP codes, link confirmations, reset codes,
 * reminders). The Telegram sender is App\Services\TelegramService; locally the dev inbox.
 * MessagingServiceProvider chooses one from config('services.telegram').
 *
 * send() never throws for a delivery problem: it returns true when the message was
 * delivered and false when it was not, so a caller can tell the user (OTP, reset code)
 * or carry on (notices). Implementations must never write message contents to the log.
 */
interface MessageSender
{
    public function send(string $chatId, string $text): bool;
}
