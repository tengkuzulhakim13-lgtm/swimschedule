<?php

use App\Enums\Role;
use App\Http\Controllers\Instructor\AttendanceController;
use App\Http\Controllers\Instructor\AvailabilityController;
use App\Http\Controllers\Instructor\DashboardController;
use App\Http\Controllers\Instructor\LeaveController;
use App\Http\Controllers\Instructor\RosterController;
use App\Http\Controllers\Instructor\ScheduleController;
use App\Http\Controllers\Instructor\TestResultController;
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
        Route::get('/availability/{availability}/edit', [AvailabilityController::class, 'edit'])->name('availability.edit');
        Route::put('/availability/{availability}', [AvailabilityController::class, 'update'])->name('availability.update');
        Route::delete('/availability/{availability}', [AvailabilityController::class, 'destroy'])->name('availability.destroy');

        Route::get('/schedule', ScheduleController::class)->name('schedule');

        Route::get('/roster', RosterController::class)->name('roster');
        Route::post('/roster/{session}/attendance', AttendanceController::class)->name('attendance.store');
        Route::post('/bookings/{booking}/test-result', TestResultController::class)->name('test-result.store');

        Route::get('/leave', [LeaveController::class, 'index'])->name('leave.index');
        Route::post('/leave', [LeaveController::class, 'store'])->name('leave.store');
        Route::post('/leave/{leaveRequest}/cancel', [LeaveController::class, 'cancel'])->name('leave.cancel');
    });
