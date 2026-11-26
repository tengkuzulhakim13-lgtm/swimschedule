<?php

use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

/*
| Notifications and announcements page shared by all three roles (E2). No route takes a
| notification id: both actions work only on the signed-in user's own notifications.
*/

Route::middleware(['auth', 'active'])->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
});
