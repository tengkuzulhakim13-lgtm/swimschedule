<?php

use App\Enums\Role;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RegistrationReviewController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
| Admin pages: signed in, approved (active) and role admin only (403 for other roles).
*/

Route::middleware(['auth', 'active', 'role:'.Role::Admin->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/approve', [RegistrationReviewController::class, 'approve'])->name('users.approve');
        Route::post('/users/{user}/reject', [RegistrationReviewController::class, 'reject'])->name('users.reject');
    });
