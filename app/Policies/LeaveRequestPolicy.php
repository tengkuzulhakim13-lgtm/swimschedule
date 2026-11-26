<?php

namespace App\Policies;

use App\Enums\LeaveStatus;
use App\Enums\Role;
use App\Models\LeaveRequest;
use App\Models\User;

/** Leave requests (Instructor06): an instructor submits their own and cancels only their own pending ones. */
class LeaveRequestPolicy
{
    public function create(User $actor): bool
    {
        return $actor->role === Role::Instructor && $actor->instructor !== null;
    }

    public function cancel(User $actor, LeaveRequest $leave): bool
    {
        return $actor->role === Role::Instructor
            && $actor->instructor !== null
            && $leave->instructor_id === $actor->instructor->id
            && $leave->status === LeaveStatus::Pending;
    }
}
