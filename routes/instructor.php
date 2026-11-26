<?php

use App\Enums\Role;
use App\Http\Controllers\Instructor\AvailabilityController;
use App\Http\Controllers\Instructor\DashboardController;
use Illuminate\Support\Facades\Route;

/*
| Instructor pages: signed in, approved (active) and role instructor only (403 for other roles).
| No route takes an instructor id: every page works on the signed-in instructor's own profile.
*/

Route::middleware(['auth', 'active', 'role:'.Role::Instructor->value])
    ->prefix('instructor')
    ->name('instructor.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/availability', [AvailabilityController::class, 'index'])->name('availability.index');
        Route::post('/availability', [AvailabilityController::class, 'store'])->name('availability.store');
    });
