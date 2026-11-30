<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Swimmer;
use App\Models\User;

/**
 * Swimmer profiles (User02, business rule 11): a member sees, adds, edits and books only the
 * swimmers on their own account. No one else uses these member pages.
 */
class SwimmerPolicy
{
    public function viewAny(User $actor): bool
    {
        return $this->isMember($actor);
    }

    public function create(User $actor): bool
    {
        return $this->isMember($actor);
    }

    /** See the swimmer's progress and attendance (H8). */
    public function view(User $actor, Swimmer $swimmer): bool
    {
        return $this->owns($actor, $swimmer);
    }

    public function update(User $actor, Swimmer $swimmer): bool
    {
        return $this->owns($actor, $swimmer);
    }

    /** Book classes for this swimmer (the booking wizard). */
    public function book(User $actor, Swimmer $swimmer): bool
    {
        return $this->owns($actor, $swimmer);
    }

    private function owns(User $actor, Swimmer $swimmer): bool
    {
        return $this->isMember($actor) && $swimmer->member_id === $actor->member->id;
    }

    private function isMember(User $actor): bool
    {
        return $actor->role === Role::Member && $actor->member !== null;
    }
}
