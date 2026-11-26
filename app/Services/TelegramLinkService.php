<?php

namespace App\Services;

use App\Models\User;
use App\Services\Messaging\MessageSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Links an account to a Telegram chat. The deep link carries a random one-time token;
 * only its SHA-256 hash is stored, valid for 15 minutes. The webhook (Phase J) and the
 * local "Simulate link" button both finish the link through complete().
 */
class TelegramLinkService
{
    private const TOKEN_MINUTES = 15;

    public function __construct(private readonly MessageSender $messages) {}

    /** A fresh t.me deep link for the account, or null while no bot is configured (before Phase J). */
    public function createLink(User $user): ?string
    {
        $bot = config('services.telegram.bot_username');

        if (blank($bot)) {
            return null;
        }

        $token = Str::random(40);

        DB::transaction(function () use ($user, $token) {
            $user->telegramLinkTokens()->whereNull('used_at')->delete();
            $user->telegramLinkTokens()->create([
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(self::TOKEN_MINUTES),
            ]);
        });

        return "https://t.me/{$bot}?start={$token}";
    }

    /** Saves the chat, marks the account linked and confirms it in the chat. */
    public function complete(User $user, string $chatId): void
    {
        DB::transaction(function () use ($user, $chatId) {
            $user->forceFill(['telegram_chat_id' => $chatId, 'telegram_linked_at' => now()])->save();
            $user->telegramLinkTokens()->whereNull('used_at')->update(['used_at' => now()]);
        });

        $this->messages->send($chatId, "SwimSchedule: Telegram is now linked to your account ({$user->username}). Your login codes will arrive here.");
    }

    /** Local development only: link the account to a pretend chat without the bot. */
    public function simulate(User $user): void
    {
        $this->complete($user, 'dev-'.$user->id);
    }
}
