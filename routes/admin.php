<?php

use App\Enums\Role;
use App\Http\Controllers\Admin\AccountStatusController;
use App\Http\Controllers\Admin\CertificationController;
use App\Http\Controllers\Admin\ClassSetupController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InstructorController;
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
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/deactivate', [AccountStatusController::class, 'deactivate'])->name('users.deactivate');
        Route::post('/users/{user}/activate', [AccountStatusController::class, 'activate'])->name('users.activate');

        Route::get('/class-setup', ClassSetupController::class)->name('class-setup');

        Route::get('/instructors', [InstructorController::class, 'index'])->name('instructors.index');
        Route::get('/instructors/{instructor}/certifications/create', [CertificationController::class, 'create'])->name('certifications.create');
        Route::post('/instructors/{instructor}/certifications', [CertificationController::class, 'store'])->name('certifications.store');
        Route::get('/certifications/{certification}/edit', [CertificationController::class, 'edit'])->name('certifications.edit');
        Route::put('/certifications/{certification}', [CertificationController::class, 'update'])->name('certifications.update');
        Route::delete('/certifications/{certification}', [CertificationController::class, 'destroy'])->name('certifications.destroy');
    });
