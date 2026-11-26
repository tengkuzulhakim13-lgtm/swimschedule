<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\MemberMessage;
use App\Services\Messaging\MessageSender;

/**
 * Tells a member about their bookings or payments: an in-app notification always, and the
 * same text on Telegram when the account linked it. The text is never logged.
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
