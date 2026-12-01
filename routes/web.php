<?php

use App\Http\Controllers\Dev\DevMessagesController;
use App\Http\Controllers\FallbackController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

require __DIR__.'/auth.php';
require __DIR__.'/dashboard.php';
require __DIR__.'/profile.php';
require __DIR__.'/notifications.php';
require __DIR__.'/admin.php';
require __DIR__.'/instructor.php';
require __DIR__.'/member.php';
require __DIR__.'/webhooks.php';

// Developer-only component gallery and layout previews; 404 outside the local environment.
Route::middleware('local.only')->prefix('styleguide')->name('styleguide')->group(function () {
    Route::view('/', 'styleguide.index');
    Route::view('/layouts/guest', 'styleguide.previews.guest')->name('.guest');
    Route::view('/layouts/app', 'styleguide.previews.app')->name('.app');
    Route::view('/layouts/wizard', 'styleguide.previews.wizard')->name('.wizard');
});

// Developer-only inbox for messages that would go to Telegram (before Phase J); 404 outside local.
Route::get('/dev/messages', DevMessagesController::class)->middleware('local.only')->name('dev.messages');

// Unknown addresses: answered inside the web middleware, so the 404 page knows who is signed in (I2).
Route::fallback(FallbackController::class);
