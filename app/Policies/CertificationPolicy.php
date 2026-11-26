<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Certification;
use App\Models\User;

/** Instructor certifications (F6): only the admin adds, edits and deletes them. */
class CertificationPolicy
{
    public function create(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }

    public function update(User $actor, Certification $certification): bool
    {
        return $actor->role === Role::Admin;
    }

    public function delete(User $actor, Certification $certification): bool
    {
        return $actor->role === Role::Admin;
    }
}
