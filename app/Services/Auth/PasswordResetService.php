<?php

namespace App\Services\Auth;

use App\Enums\OtpPurpose;
use App\Enums\OtpResult;
use App\Exceptions\OtpNotSent;
use App\Exceptions\OtpThrottled;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Password reset by a code sent to the account's Telegram chat (purpose "reset" in
 * login_otps, with the same hashing, expiry, single use, lock and resend limits as login).
 * Neither method tells the caller whether the email belongs to an account.
 */
class PasswordResetService
{
    public function __construct(private readonly OtpService $otps) {}

    /**
     * Sends a reset code when the email belongs to an account with Telegram linked; otherwise does
     * nothing. False only when Telegram did not take the code (withdrawn, limits not used up), so
     * the page can ask the user to try again.
     */
    public function sendCode(string $email): bool
    {
        $user = $this->linkedUser($email);

        if ($user === null) {
            Hash::make(Str::random(16)); // similar timing whether or not the account exists

            return true;
        }

        try {
            $this->otps->issue($user, OtpPurpose::Reset);
        } catch (OtpThrottled) {
            // Too soon for another code: say nothing different; the last code still works.
        } catch (OtpNotSent) {
            return false;
        }

        return true;
    }

    /** Changes the password when the code is right; false for any failure (same answer for every reason). */
    public function reset(string $email, string $code, string $password): bool
    {
        $user = $this->linkedUser($email);

        if ($user === null || $this->otps->verify($user, $code, OtpPurpose::Reset) !== OtpResult::Valid) {
            return false;
        }

        DB::transaction(function () use ($user, $password) {
            $user->password = $password; // hashed by the model cast
            $user->setRememberToken(Str::random(60));
            $user->save();

            $user->loginOtps()->where('purpose', OtpPurpose::Reset)->whereNull('consumed_at')->update(['consumed_at' => now()]);
        });

        return true;
    }

    private function linkedUser(string $email): ?User
    {
        return User::where('email', trim($email))->whereNotNull('telegram_linked_at')->first();
    }
}
