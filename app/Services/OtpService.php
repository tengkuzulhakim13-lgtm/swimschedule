<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Enums\OtpResult;
use App\Models\LoginOtp;
use App\Models\User;
use App\Services\Messaging\MessageSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * One-time codes for login (and later password reset). A code is 6 digits, stored only
 * as a hash, valid for config('swimschedule.otp_expiry_seconds'), usable once, and locked
 * after config('swimschedule.otp_max_attempts') wrong tries. A new code replaces older
 * ones. Codes are sent through the MessageSender and never written to the log.
 */
class OtpService
{
    public function __construct(private readonly MessageSender $messages) {}

    /** Creates a new code, invalidates older ones and sends it to the user's Telegram chat. */
    public function issue(User $user, OtpPurpose $purpose): void
    {
        if (blank($user->telegram_chat_id)) {
            throw new RuntimeException('A one-time code needs a linked Telegram chat.');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $seconds = config('swimschedule.otp_expiry_seconds');

        DB::transaction(function () use ($user, $purpose, $code, $seconds) {
            $this->unused($user, $purpose)->update(['consumed_at' => now()]);

            $user->loginOtps()->create([
                'purpose' => $purpose,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addSeconds($seconds),
            ]);
        });

        $this->messages->send($user->telegram_chat_id, "SwimSchedule {$purpose->value} code: {$code}\nIt expires in {$seconds} seconds. Never share this code with anyone.");
    }

    /** Checks a code against the user's latest code for this purpose; a valid code is used up. */
    public function verify(User $user, string $code, OtpPurpose $purpose): OtpResult
    {
        return DB::transaction(function () use ($user, $code, $purpose) {
            $otp = $user->loginOtps()->where('purpose', $purpose)->latest('id')->lockForUpdate()->first();

            $result = match (true) {
                $otp === null || $otp->consumed_at !== null => OtpResult::Missing,
                $otp->expires_at->isPast() => OtpResult::Expired,
                $otp->attempts >= config('swimschedule.otp_max_attempts') => OtpResult::Locked,
                ! Hash::check($code, $otp->code_hash) => OtpResult::Invalid,
                default => OtpResult::Valid,
            };

            if ($result === OtpResult::Invalid) {
                $otp->forceFill(['attempts' => $otp->attempts + 1])->save();

                return $this->triesLeft($otp) === 0 ? OtpResult::Locked : OtpResult::Invalid;
            }

            if ($result === OtpResult::Valid) {
                $otp->forceFill(['consumed_at' => now()])->save();
            }

            return $result;
        });
    }

    /** The latest usable code for the page (countdown), or null. */
    public function current(User $user, OtpPurpose $purpose): ?LoginOtp
    {
        return $this->unused($user, $purpose)->where('expires_at', '>', now())->latest('id')->first();
    }

    public function triesLeftFor(User $user, OtpPurpose $purpose): int
    {
        $otp = $user->loginOtps()->where('purpose', $purpose)->latest('id')->first();

        return $otp ? $this->triesLeft($otp) : 0;
    }

    private function triesLeft(LoginOtp $otp): int
    {
        return max(0, config('swimschedule.otp_max_attempts') - $otp->attempts);
    }

    private function unused(User $user, OtpPurpose $purpose)
    {
        return $user->loginOtps()->where('purpose', $purpose)->whereNull('consumed_at');
    }
}
