<?php

namespace App\Services\Auth;

use App\Enums\Role;
use App\Models\User;

/**
 * Development switch: the one admin may skip the one-time code after a correct password, but only
 * when config('swimschedule.admin_skip_otp') is on AND the app runs in the local environment.
 * In every other environment, and for every other role, the code is always required.
 */
class AdminOtpSkip
{
    public function allows(User $user): bool
    {
        return config('swimschedule.admin_skip_otp') === true
            && app()->environment('local')
            && $user->role === Role::Admin;
    }
}
