<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

/** Public holidays page (Admin11): only the admin sees the stored list (and, from J7, syncs it). */
class PublicHolidayPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }
}
