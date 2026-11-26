<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Availability;
use App\Models\User;

/** Availability slots (Instructor02): an instructor adds slots for themselves and edits or deletes only their own. */
class AvailabilityPolicy
{
    public function create(User $actor): bool
    {
        return $actor->role === Role::Instructor && $actor->instructor !== null;
    }

    public function update(User $actor, Availability $availability): bool
    {
        return $this->owns($actor, $availability);
    }

    public function delete(User $actor, Availability $availability): bool
    {
        return $this->owns($actor, $availability);
    }

    private function owns(User $actor, Availability $availability): bool
    {
        return $actor->role === Role::Instructor
            && $actor->instructor !== null
            && $availability->instructor_id === $actor->instructor->id;
    }
}
