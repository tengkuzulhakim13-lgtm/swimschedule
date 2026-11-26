<?php

namespace App\Observers;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Exceptions\SingleAdminViolation;
use App\Models\User;

/**
 * Application check for the one-admin rule, on every Eloquent save and delete of a user:
 * no second admin (created or promoted), and the admin is never demoted, deactivated
 * or deleted. The unique users.admin_slot index is the database guard behind it.
 */
class SingleAdminGuard
{
    public function creating(User $user): void
    {
        if ($user->role === Role::Admin && User::where('role', Role::Admin)->exists()) {
            throw SingleAdminViolation::secondAdmin();
        }
    }

    public function updating(User $user): void
    {
        $wasAdmin = $user->getOriginal('role') === Role::Admin;

        if (! $wasAdmin && $user->role === Role::Admin) {
            throw SingleAdminViolation::secondAdmin();
        }

        if ($wasAdmin && $user->role !== Role::Admin) {
            throw SingleAdminViolation::adminProtected('demoted');
        }

        if ($wasAdmin && $user->status !== UserStatus::Active) {
            throw SingleAdminViolation::adminProtected('deactivated');
        }
    }

    public function deleting(User $user): void
    {
        if ($user->getOriginal('role') === Role::Admin) {
            throw SingleAdminViolation::adminProtected('deleted');
        }
    }
}
