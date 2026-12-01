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

    // Wrong tries allowed on one code before it is locked (a new code is then needed).
    'otp_max_attempts' => 5,

    // Resend limits: wait this many seconds between two codes, and send at most
    // this many codes per hour (password logins and Resend both count).
    'otp_resend_seconds' => 30,
    'otp_max_per_hour' => 5,

    // Development only: the admin logs in with the password alone (no one-time code).
    // Works only when the app runs in the local environment; ignored everywhere else.
    'admin_skip_otp' => (bool) env('ADMIN_SKIP_OTP', false),

    /*
    |--------------------------------------------------------------------------
    | Reschedule and cancel notice (business rule 3)
    |--------------------------------------------------------------------------
    |
    | A member can reschedule or cancel a class only if it starts at least
    | this many hours from now. The admin is not bound by it.
    |
    */

    'change_notice_hours' => (int) env('CHANGE_NOTICE_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Local dev inbox
    |--------------------------------------------------------------------------
    |
    | Before the Telegram bot exists (Phase J), messages are kept in the cache
    | for this many minutes and shown at /dev/messages (local only).
    | They are never written to the log.
    |
    */

    'dev_inbox_minutes' => 10,

    /*
    |--------------------------------------------------------------------------
    | Instructor certifications
    |--------------------------------------------------------------------------
    |
    | A certification that expires within this many days is shown as
    | "expiring soon" on the admin Instructors page.
    |
    */

    'certification_expiring_days' => 30,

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
