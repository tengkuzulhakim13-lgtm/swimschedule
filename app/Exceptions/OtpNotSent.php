<?php

namespace App\Exceptions;

use RuntimeException;

/** Telegram did not take the one-time code; the code was withdrawn and does not count towards the limits. */
class OtpNotSent extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The one-time code could not be sent.');
    }

    public function userMessage(): string
    {
        return __('We could not send the code to your Telegram just now. Please try again in a moment with Resend code.');
    }
}
