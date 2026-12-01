<?php

use App\Enums\Role;
use App\Http\Controllers\Admin\AccountStatusController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\BookingActionController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\CertificationController;
use App\Http\Controllers\Admin\ClassSessionController;
use App\Http\Controllers\Admin\ClassSetupController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\HolidaySyncController;
use App\Http\Controllers\Admin\InstructorController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PaymentProofController;
use App\Http\Controllers\Admin\PaymentRecordController;
use App\Http\Controllers\Admin\PaymentSettingsController;
use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Http\Controllers\Admin\PoolController;
use App\Http\Controllers\Admin\RegistrationReviewController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RescheduleDecisionController;
use App\Http\Controllers\Admin\SessionCancellationController;
use App\Http\Controllers\Admin\SkillLevelController;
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
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/deactivate', [AccountStatusController::class, 'deactivate'])->name('users.deactivate');
        Route::post('/users/{user}/activate', [AccountStatusController::class, 'activate'])->name('users.activate');

        Route::get('/class-setup', ClassSetupController::class)->name('class-setup');
        Route::prefix('class-setup')->group(function () {
            Route::resource('skill-levels', SkillLevelController::class)->only(['create', 'store', 'edit', 'update'])->parameters(['skill-levels' => 'skillLevel']);
            Route::resource('pools', PoolController::class)->only(['create', 'store', 'edit', 'update']);
            Route::resource('packages', PackageController::class)->only(['create', 'store', 'edit', 'update']);
        });

        Route::get('/sessions', [ClassSessionController::class, 'index'])->name('sessions.index');
        Route::post('/sessions', [ClassSessionController::class, 'store'])->name('sessions.store');
        Route::get('/sessions/{session}/edit', [ClassSessionController::class, 'edit'])->name('sessions.edit');
        Route::put('/sessions/{session}', [ClassSessionController::class, 'update'])->name('sessions.update');
        Route::post('/sessions/{session}/cancel', SessionCancellationController::class)->name('sessions.cancel');

        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}/edit', [BookingActionController::class, 'edit'])->name('bookings.edit');
        Route::put('/bookings/{booking}', [BookingActionController::class, 'update'])->name('bookings.update');
        Route::post('/bookings/{booking}/cancel', [BookingActionController::class, 'cancel'])->name('bookings.cancel');
        Route::post('/reschedule-requests/{rescheduleRequest}/approve', [RescheduleDecisionController::class, 'approve'])->name('reschedule-requests.approve');
        Route::post('/reschedule-requests/{rescheduleRequest}/reject', [RescheduleDecisionController::class, 'reject'])->name('reschedule-requests.reject');

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payment-settings', [PaymentSettingsController::class, 'edit'])->name('payment-settings.edit');
        Route::put('/payment-settings', [PaymentSettingsController::class, 'update'])->name('payment-settings.update');
        Route::get('/payments/{payment}/edit', [PaymentRecordController::class, 'edit'])->name('payments.edit');
        Route::put('/payments/{payment}', [PaymentRecordController::class, 'update'])->name('payments.update');
        Route::get('/payments/{payment}/proof', PaymentProofController::class)->name('payments.proof');
        Route::post('/payments/{payment}/mark-paid', [PaymentVerificationController::class, 'markPaid'])->name('payments.mark-paid');
        Route::post('/payments/{payment}/reject', [PaymentVerificationController::class, 'reject'])->name('payments.reject');

        Route::resource('announcements', AnnouncementController::class)->except(['create', 'show']);
        Route::get('/reports', ReportController::class)->name('reports');
        Route::get('/holidays', [HolidayController::class, 'index'])->name('holidays.index');
        Route::post('/holidays/sync', HolidaySyncController::class)->middleware('throttle:holiday-sync')->name('holidays.sync');

        Route::get('/instructors', [InstructorController::class, 'index'])->name('instructors.index');
        Route::get('/instructors/{instructor}/certifications/create', [CertificationController::class, 'create'])->name('certifications.create');
        Route::post('/instructors/{instructor}/certifications', [CertificationController::class, 'store'])->name('certifications.store');
        Route::get('/certifications/{certification}/edit', [CertificationController::class, 'edit'])->name('certifications.edit');
        Route::put('/certifications/{certification}', [CertificationController::class, 'update'])->name('certifications.update');
        Route::delete('/certifications/{certification}', [CertificationController::class, 'destroy'])->name('certifications.destroy');
    });
