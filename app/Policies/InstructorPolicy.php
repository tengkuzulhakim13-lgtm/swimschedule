<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Instructor;
use App\Models\User;

/** Instructor management (Admin03): only the admin sees instructors and manages their certifications. */
class InstructorPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }

    public function manageCertifications(User $actor, Instructor $instructor): bool
    {
        return $actor->role === Role::Admin;
    }
}
