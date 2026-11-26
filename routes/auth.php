<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SimulateTelegramLinkController;
use App\Http\Controllers\Auth\TelegramLinkController;
use Illuminate\Support\Facades\Route;

/*
| Authentication screens (Phase D). Nobody is logged in before a correct one-time code.
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');

    Route::get('/verify-otp', [OtpController::class, 'show'])->name('otp.show');
    Route::post('/verify-otp', [OtpController::class, 'verify'])->middleware('throttle:otp')->name('otp.verify');
    Route::post('/verify-otp/resend', [OtpController::class, 'resend'])->middleware('throttle:otp')->name('otp.resend');

    Route::get('/reset-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/reset-password/code', [PasswordResetController::class, 'sendCode'])->middleware('throttle:password-reset')->name('password.code');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:otp')->name('password.update');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:register')->name('register.store');

    Route::get('/register/telegram', [TelegramLinkController::class, 'show'])->name('telegram.link');

    // Development only: link the pending account without the Telegram bot (404 outside local).
    Route::post('/register/telegram/simulate', SimulateTelegramLinkController::class)
        ->middleware('local.only')
        ->name('telegram.simulate');
});
