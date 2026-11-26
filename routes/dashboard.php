<?php

use App\Http\Controllers\Auth\AccountStatusController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentQrController;
use Illuminate\Support\Facades\Route;

/*
| Signed-in pages shared by every role. Role pages are in admin.php, instructor.php and
| member.php (auth + active + role). /dashboard sends each account to its own dashboard.
*/

Route::middleware('auth')->group(function () {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/account/pending', [AccountStatusController::class, 'pending'])->name('account.pending');
    Route::get('/account/inactive', [AccountStatusController::class, 'inactive'])->name('account.inactive');

    Route::middleware('active')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        // The club's payment QR image (private disk), for every signed-in user; members pay with it (H10).
        Route::get('/payment-qr', PaymentQrController::class)->name('payment-qr');
    });
});
