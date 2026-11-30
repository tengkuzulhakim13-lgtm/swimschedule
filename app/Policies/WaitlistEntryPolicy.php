<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Models\WaitlistEntry;

/** K2: a member can leave only their own swimmers' waitlist entries. */
class WaitlistEntryPolicy
{
    public function delete(User $actor, WaitlistEntry $entry): bool
    {
        return $actor->role === Role::Member
            && $actor->member !== null
            && $entry->swimmer?->member_id === $actor->member->id;
    }
}
