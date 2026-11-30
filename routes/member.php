<?php

use App\Enums\Role;
use App\Http\Controllers\Member\BookingConfirmationController;
use App\Http\Controllers\Member\BookMoreController;
use App\Http\Controllers\Member\BookPackageController;
use App\Http\Controllers\Member\BookPaymentController;
use App\Http\Controllers\Member\BookSessionsController;
use App\Http\Controllers\Member\CancelBookingController;
use App\Http\Controllers\Member\CertificateController;
use App\Http\Controllers\Member\DashboardController;
use App\Http\Controllers\Member\PayByTransferController;
use App\Http\Controllers\Member\PaymentController;
use App\Http\Controllers\Member\ProgressController;
use App\Http\Controllers\Member\RescheduleController;
use App\Http\Controllers\Member\ScheduleController;
use App\Http\Controllers\Member\SwimmerController;
use App\Http\Controllers\Member\WaitlistController;
use Illuminate\Support\Facades\Route;

/*
| Member ("User") pages: signed in, approved (active) and role member only (403 for other roles).
| No route takes a member id: every page works on the signed-in member's own profile and swimmers.
*/

Route::middleware(['auth', 'active', 'role:'.Role::Member->value])
    ->prefix('user')
    ->name('member.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/swimmers', [SwimmerController::class, 'index'])->name('swimmers.index');
        Route::post('/swimmers', [SwimmerController::class, 'store'])->name('swimmers.store');
        Route::get('/swimmers/{swimmer}/edit', [SwimmerController::class, 'edit'])->name('swimmers.edit');
        Route::put('/swimmers/{swimmer}', [SwimmerController::class, 'update'])->name('swimmers.update');

        Route::get('/book/package', [BookPackageController::class, 'show'])->name('book.package');
        Route::post('/book/package', [BookPackageController::class, 'store'])->name('book.package.store');
        Route::get('/book/sessions', [BookSessionsController::class, 'show'])->name('book.sessions');
        Route::post('/book/sessions/select', [BookSessionsController::class, 'select'])->name('book.sessions.select');
        Route::post('/book/sessions/remove', [BookSessionsController::class, 'remove'])->name('book.sessions.remove');
        Route::get('/book/payment', [BookPaymentController::class, 'show'])->name('book.payment');
        Route::post('/book/payment', [BookPaymentController::class, 'store'])->name('book.payment.store');
        Route::get('/book/confirmation/{payment}', BookingConfirmationController::class)->name('book.confirmation');
        Route::post('/enrolments/{enrolment}/book-more', [BookMoreController::class, 'start'])->name('enrolments.book-more');
        Route::post('/book/more', [BookMoreController::class, 'store'])->name('book.more.store');
        Route::post('/waitlist', [WaitlistController::class, 'store'])->name('waitlist.store');
        Route::delete('/waitlist/{waitlistEntry}', [WaitlistController::class, 'destroy'])->name('waitlist.destroy');

        Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule');
        Route::get('/schedule/print', [ScheduleController::class, 'print'])->name('schedule.print');

        Route::get('/progress', ProgressController::class)->name('progress');

        Route::get('/certificates', [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('/certificates/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments');
        Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
        Route::get('/payments/{payment}/pay', [PayByTransferController::class, 'show'])->name('payments.pay');
        Route::post('/payments/{payment}/proof', [PayByTransferController::class, 'store'])->name('payments.proof');

        Route::get('/bookings/{booking}/reschedule', [RescheduleController::class, 'create'])->name('bookings.reschedule');
        Route::post('/bookings/{booking}/reschedule', [RescheduleController::class, 'store'])->name('bookings.reschedule.store');
        Route::get('/bookings/{booking}/cancel', [CancelBookingController::class, 'create'])->name('bookings.cancel');
        Route::post('/bookings/{booking}/cancel', [CancelBookingController::class, 'store'])->name('bookings.cancel.store');
    });
