<?php

namespace App\Enums;

/** Outcome of checking a one-time code (OtpService::verify). */
enum OtpResult: string
{
    case Valid = 'valid';
    case Invalid = 'invalid';
    case Expired = 'expired';
    case Locked = 'locked';
    case Missing = 'missing';

    /** The message shown on the OTP page for a failed check. */
    public function message(int $triesLeft = 0): string
    {
        return match ($this) {
            self::Valid => '',
            self::Invalid => trans_choice('That code is not right. You have :count try left.|That code is not right. You have :count tries left.', $triesLeft),
            self::Expired => 'This code has expired. Request a new code.',
            self::Locked => 'Too many wrong tries for this code. Request a new code.',
            self::Missing => 'This code can no longer be used. Request a new code.',
        };
    }
}
