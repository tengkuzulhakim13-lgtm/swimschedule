<?php

namespace App\Services\Messaging;

/**
 * Message sender for local development and tests: puts messages in the dev inbox instead of
 * Telegram. Outside local and testing it delivers nothing and reports a failed send.
 */
class DevInboxSender implements MessageSender
{
    public function __construct(private readonly DevInbox $inbox) {}

    public function send(string $chatId, string $text): bool
    {
        if (! app()->environment(['local', 'testing'])) {
            return false;
        }

        $this->inbox->push($chatId, $text);

        return true;
    }
}
