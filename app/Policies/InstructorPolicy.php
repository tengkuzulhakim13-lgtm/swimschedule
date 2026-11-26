<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

/** Instructor management (Admin03): only the admin sees the instructors page. */
class InstructorPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }
}
