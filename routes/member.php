<?php

use App\Enums\Role;
use Illuminate\Support\Facades\Route;

/*
| Member pages: signed in, approved (active) and role member only (403 for other roles).
*/

Route::middleware(['auth', 'active', 'role:'.Role::Member->value])
    ->prefix('user')
    ->name('member.')
    ->group(function () {
        Route::view('/', 'member.dashboard')->name('dashboard');
    });
