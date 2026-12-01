<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\MemberMessage;
use App\Services\Messaging\MessageSender;

/**
 * Tells a member about their bookings, payments and certificates (and the admin about a proof to
 * check): an in-app notification always, and the same text on Telegram when the account linked it.
 * An unlinked account gets no Telegram message, and a failed send never breaks the caller.
 * The text is never logged and never carries bank details or file names.
 */
class MemberNotifier
{
    public function __construct(private readonly MessageSender $messages) {}

    public function send(User $user, MemberMessage $message): void
    {
        $user->notify($message);

        if (filled($user->telegram_chat_id)) {
            $this->messages->send($user->telegram_chat_id, 'SwimSchedule: '.$message->message());
        }
    }
}
