<?php

use App\Enums\Role;
use Illuminate\Support\Facades\Route;

/*
| Instructor pages: signed in, approved (active) and role instructor only (403 for other roles).
*/

Route::middleware(['auth', 'active', 'role:'.Role::Instructor->value])
    ->prefix('instructor')
    ->name('instructor.')
    ->group(function () {
        Route::view('/', 'instructor.dashboard')->name('dashboard');
    });
