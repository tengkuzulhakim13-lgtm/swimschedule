<?php

use App\Http\Controllers\Profile\PasswordController;
use App\Http\Controllers\Profile\ProfileController;
use App\Http\Controllers\Profile\ProfileTelegramController;
use App\Http\Controllers\Profile\ProfileTelegramUnlinkController;
use Illuminate\Support\Facades\Route;

/*
| Profile page shared by all three roles (E1). No route takes an account id: every action
| works only on the signed-in user ($request->user()).
*/

Route::middleware(['auth', 'active'])->prefix('profile')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'show'])->name('show');
    Route::put('/', [ProfileController::class, 'update'])->name('update');
    Route::put('/password', PasswordController::class)->middleware('throttle:6,1')->name('password');
    Route::post('/telegram', ProfileTelegramController::class)->middleware('throttle:6,1')->name('telegram');
    Route::post('/telegram/unlink', ProfileTelegramUnlinkController::class)->middleware('throttle:6,1')->name('telegram.unlink');
});
