<?php

namespace App\Services;

use App\Enums\TelegramLinkOutcome;
use App\Models\TelegramLinkToken;
use App\Models\User;
use App\Services\Messaging\MessageSender;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Links an account to a Telegram chat. The deep link carries a random one-time token;
 * only its SHA-256 hash is stored, valid for 15 minutes and usable once. The webhook
 * finishes the link through linkByToken(); the local "Simulate link" button through simulate().
 */
class TelegramLinkService
{
    private const TOKEN_MINUTES = 15;

    public function __construct(private readonly MessageSender $messages) {}

    /** A fresh t.me deep link for the account, or null while no bot is configured. */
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

    /**
     * Links the token's account to the chat. Unknown, expired and used tokens change nothing;
     * a chat that already belongs to another account is refused and the token stays unused.
     */
    public function linkByToken(string $token, string $chatId): TelegramLinkOutcome
    {
        try {
            return DB::transaction(function () use ($token, $chatId) {
                $row = TelegramLinkToken::where('token_hash', hash('sha256', $token))->lockForUpdate()->first();

                if ($row === null || $row->used_at !== null || $row->expires_at->isPast()) {
                    return TelegramLinkOutcome::InvalidToken;
                }

                $user = User::whereKey($row->user_id)->lockForUpdate()->firstOrFail();

                if (User::where('telegram_chat_id', $chatId)->whereKeyNot($user->id)->exists()) {
                    return TelegramLinkOutcome::ChatTaken;
                }

                $outcome = $user->telegram_linked_at !== null ? TelegramLinkOutcome::AlreadyLinked : TelegramLinkOutcome::Linked;
                if ($outcome === TelegramLinkOutcome::Linked) {
                    $user->forceFill(['telegram_chat_id' => $chatId, 'telegram_linked_at' => now()])->save();
                }
                $user->telegramLinkTokens()->whereNull('used_at')->update(['used_at' => now()]);

                return $outcome;
            });
        } catch (UniqueConstraintViolationException) {
            return TelegramLinkOutcome::ChatTaken; // another account took the chat at the same moment
        }
    }

    /** Local development only: link the account to a pretend chat without the bot, and confirm it in the dev inbox. */
    public function simulate(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->forceFill(['telegram_chat_id' => 'dev-'.$user->id, 'telegram_linked_at' => now()])->save();
            $user->telegramLinkTokens()->whereNull('used_at')->update(['used_at' => now()]);
        });

        $this->messages->send('dev-'.$user->id, "SwimSchedule: Telegram is now linked to your account ({$user->username}). Your login codes will arrive here.");
    }
}
