<?php

namespace App\Services\Messaging;

use RuntimeException;

/** Message sender for local development and tests: puts messages in the dev inbox instead of Telegram. */
class DevInboxSender implements MessageSender
{
    public function __construct(private readonly DevInbox $inbox) {}

    public function send(string $chatId, string $text): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('The dev inbox only works locally. Configure the Telegram sender (Phase J).');
        }

        $this->inbox->push($chatId, $text);
    }
}
