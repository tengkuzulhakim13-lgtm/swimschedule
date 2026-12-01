<?php

namespace App\Enums;

/** What happened to a "/start <token>" message from Telegram, and the short reply sent back to that chat. */
enum TelegramLinkOutcome: string
{
    case Linked = 'linked';
    case AlreadyLinked = 'already_linked';
    case InvalidToken = 'invalid_token';
    case ChatTaken = 'chat_taken';
    case NoToken = 'no_token';

    public function reply(): string
    {
        return match ($this) {
            self::Linked => 'SwimSchedule: Telegram is now linked to your account. Your login codes and class reminders will arrive here. Go back to SwimSchedule and tap Check again.',
            self::AlreadyLinked => 'SwimSchedule: your account is already linked to Telegram.',
            self::InvalidToken => 'SwimSchedule: this link is not valid or has expired. Open the Link Telegram page in SwimSchedule again for a new link.',
            self::ChatTaken => 'SwimSchedule: this Telegram chat is already linked to another SwimSchedule account, so it cannot be linked again.',
            self::NoToken => 'SwimSchedule: to link your account, open the Link Telegram page in SwimSchedule and tap Link Telegram.',
        };
    }
}
