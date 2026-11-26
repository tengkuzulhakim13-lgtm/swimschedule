<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

require __DIR__.'/auth.php';

// Developer-only component gallery and layout previews; 404 outside the local environment.
Route::middleware('local.only')->prefix('styleguide')->name('styleguide')->group(function () {
    Route::view('/', 'styleguide.index');
    Route::view('/layouts/guest', 'styleguide.previews.guest')->name('.guest');
    Route::view('/layouts/app', 'styleguide.previews.app')->name('.app');
    Route::view('/layouts/wizard', 'styleguide.previews.wizard')->name('.wizard');
});
