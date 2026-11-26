<?php

namespace App\Services\Auth;

use App\Models\User;

/**
 * Remembers, in the session, the account that has just signed up or passed the password
 * step but is not logged in (it still has to link Telegram, or enter its one-time code).
 */
class PendingAccount
{
    private const KEY = 'auth.pending_user_id';

    public function remember(User $user): void
    {
        session()->regenerate();
        session()->put(self::KEY, $user->id);
    }

    public function user(): ?User
    {
        $id = session(self::KEY);

        return $id ? User::find($id) : null;
    }

    public function forget(): void
    {
        session()->forget(self::KEY);
    }
}
