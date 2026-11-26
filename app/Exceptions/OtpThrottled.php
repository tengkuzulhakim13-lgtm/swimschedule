<?php

namespace App\Exceptions;

use RuntimeException;

/** A new one-time code was asked for too soon; carries how many seconds are left. */
class OtpThrottled extends RuntimeException
{
    public function __construct(public readonly int $secondsLeft)
    {
        parent::__construct("Wait {$secondsLeft} seconds before requesting a new code.");
    }

    public function userMessage(): string
    {
        return trans_choice(
            'Please wait :count second before requesting a new code.|Please wait :count seconds before requesting a new code.',
            $this->secondsLeft,
        );
    }
}
