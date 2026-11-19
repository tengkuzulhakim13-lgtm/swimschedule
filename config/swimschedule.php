<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Login OTP
    |--------------------------------------------------------------------------
    |
    | How long a login one-time password stays valid, in seconds.
    | The business rule is 60 seconds (1 minute).
    |
    */

    'otp_expiry_seconds' => (int) env('OTP_EXPIRY_SECONDS', 60),

    /*
    |--------------------------------------------------------------------------
    | Single admin account
    |--------------------------------------------------------------------------
    |
    | Used only by the database seeder to create the one admin account.
    | There is no default: both values must be set in .env.
    |
    */

    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
