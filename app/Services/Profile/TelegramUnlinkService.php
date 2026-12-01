<?php

namespace App\Services\Profile;

use App\Models\User;
use App\Services\Messaging\MessageSender;
use Illuminate\Support\Facades\DB;

/**
 * Unlink Telegram (an approved addition to E1). In one transaction the account's chat and linked
 * time are cleared and its unused link tokens deleted; the user stays logged in. Afterwards one
 * farewell message goes to the old chat; a failed send never blocks or undoes the unlink.
 * The chat id and the text are never logged. An instructor or member must link Telegram again
 * before the next login (the existing LoginController check).
 */
class TelegramUnlinkService
{
    public function __construct(private readonly MessageSender $messages) {}

    public function unlink(User $user): void
    {
        $oldChat = DB::transaction(function () use ($user) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $chat = $locked->telegram_linked_at !== null ? $locked->telegram_chat_id : null;

            $locked->forceFill(['telegram_chat_id' => null, 'telegram_linked_at' => null])->save();
            $locked->telegramLinkTokens()->whereNull('used_at')->delete();
            $user->setRawAttributes($locked->getAttributes(), true);

            return $chat;
        });

        if (filled($oldChat)) {
            $this->messages->send($oldChat, 'SwimSchedule: Telegram was unlinked from your SwimSchedule account.');
        }
    }
}
