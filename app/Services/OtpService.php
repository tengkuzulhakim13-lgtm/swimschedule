<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Enums\OtpResult;
use App\Exceptions\OtpNotSent;
use App\Exceptions\OtpThrottled;
use App\Models\LoginOtp;
use App\Models\User;
use App\Services\Messaging\MessageSender;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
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

    /**
     * Creates a new code, invalidates older ones and sends it to the user's Telegram chat.
     *
     * @throws OtpThrottled when a code was sent too recently or too often (D6)
     * @throws OtpNotSent when Telegram did not take the message: the new code is withdrawn,
     *                    the older code (if any) is usable again, and the limits are not used up
     */
    public function issue(User $user, OtpPurpose $purpose): void
    {
        if (blank($user->telegram_chat_id)) {
            throw new RuntimeException('A one-time code needs a linked Telegram chat.');
        }

        $wait = $this->secondsUntilNextCode($user, $purpose);
        if ($wait > 0) {
            throw new OtpThrottled($wait);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $seconds = config('swimschedule.otp_expiry_seconds');

        [$otp, $replaced] = DB::transaction(function () use ($user, $purpose, $code, $seconds) {
            $replaced = $this->unused($user, $purpose)->pluck('id');
            $this->unused($user, $purpose)->update(['consumed_at' => now()]);

            return [$user->loginOtps()->create([
                'purpose' => $purpose,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addSeconds($seconds),
            ]), $replaced];
        });

        if (! $this->messages->send($user->telegram_chat_id, "SwimSchedule {$purpose->value} code: {$code}\nIt expires in {$seconds} seconds. Never share this code with anyone.")) {
            $this->withdraw($otp, $replaced);

            throw new OtpNotSent;
        }
    }

    /** Undoes a code that never reached the user, so it uses up neither the resend wait nor the hourly limit. */
    private function withdraw(LoginOtp $otp, Collection $replaced): void
    {
        DB::transaction(function () use ($otp, $replaced) {
            $otp->delete();
            LoginOtp::whereKey($replaced)->update(['consumed_at' => null]);
        });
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

    /**
     * Seconds until another code may be sent: config('swimschedule.otp_resend_seconds') after
     * the last code, and no more than config('swimschedule.otp_max_per_hour') codes an hour.
     */
    public function secondsUntilNextCode(User $user, OtpPurpose $purpose): int
    {
        $max = config('swimschedule.otp_max_per_hour');
        $recent = $user->loginOtps()->where('purpose', $purpose)
            ->where('created_at', '>', now()->subHour())
            ->latest('id')->limit($max)->pluck('created_at');

        $waits = [0];
        if ($recent->isNotEmpty()) {
            $waits[] = config('swimschedule.otp_resend_seconds') - $this->secondsSince($recent->first());
        }
        if ($recent->count() >= $max) {
            $waits[] = 3600 - $this->secondsSince($recent->last());
        }

        return max($waits);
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

    private function secondsSince(CarbonInterface $moment): int
    {
        return now()->getTimestamp() - $moment->getTimestamp();
    }

    private function unused(User $user, OtpPurpose $purpose)
    {
        return $user->loginOtps()->where('purpose', $purpose)->whereNull('consumed_at');
    }
}
