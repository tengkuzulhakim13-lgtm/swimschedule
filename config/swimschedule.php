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
    | Sample accounts (development only)
    |--------------------------------------------------------------------------
    |
    | One password shared by every sample account that SampleDataSeeder
    | creates outside production. No default: set SAMPLE_PASSWORD in .env.
    |
    */

    'sample_password' => env('SAMPLE_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Single admin account
    |--------------------------------------------------------------------------
    |
    | Used only by the database seeder to create the one admin account.
    | Email and password have no default and must be set in .env;
    | the username defaults to "admin".
    |
    */

    'admin' => [
        'username' => env('ADMIN_USERNAME', 'admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
