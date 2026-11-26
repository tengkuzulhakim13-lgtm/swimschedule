<?php

use App\Enums\Role;
use Illuminate\Support\Facades\Route;

/*
| Admin pages: signed in, approved (active) and role admin only (403 for other roles).
*/

Route::middleware(['auth', 'active', 'role:'.Role::Admin->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::view('/', 'admin.dashboard')->name('dashboard');
    });
