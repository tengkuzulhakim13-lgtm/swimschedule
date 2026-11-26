<?php

use App\Http\Controllers\Auth\AccountStatusController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

/*
| Signed-in pages. Every dashboard route uses "active", so pending and inactive accounts
| are sent to their status page instead (D4). Role dashboards come in D9 and D10.
*/

Route::middleware('auth')->group(function () {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/account/pending', [AccountStatusController::class, 'pending'])->name('account.pending');
    Route::get('/account/inactive', [AccountStatusController::class, 'inactive'])->name('account.inactive');

    Route::middleware('active')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
    });
});
