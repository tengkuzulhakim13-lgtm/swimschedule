<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Developer-only component gallery; returns 404 outside the local environment.
Route::view('/styleguide', 'styleguide.index')
    ->middleware('local.only')
    ->name('styleguide');
