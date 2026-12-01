<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

/** Public holidays page (Admin11): only the admin sees the stored list and syncs it from the API (J7). */
class PublicHolidayPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }

    public function sync(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }
}
