<?php

namespace App\Policies;

use App\Enums\ClassSessionStatus;
use App\Enums\Role;
use App\Models\ClassSession;
use App\Models\User;

/** Class sessions (Admin05): only the admin lists, creates, edits and cancels them; a cancelled session stays as it is. */
class ClassSessionPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }

    public function create(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }

    public function update(User $actor, ClassSession $session): bool
    {
        return $actor->role === Role::Admin && $session->status === ClassSessionStatus::Scheduled;
    }

    public function cancel(User $actor, ClassSession $session): bool
    {
        return $actor->role === Role::Admin && $session->status === ClassSessionStatus::Scheduled;
    }

    /**
     * Mark attendance, remarks, levels and the final test result: the assigned instructor or the
     * admin, on a class that is not cancelled and has started (its date is today or earlier).
     */
    public function markAttendance(User $actor, ClassSession $session): bool
    {
        return $this->viewRoster($actor, $session)
            && $session->status !== ClassSessionStatus::Cancelled
            && $session->session_date->lte(today());
    }

    /** The roster and attendance of a session: only its assigned instructor or the admin (business rule 6). */
    public function viewRoster(User $actor, ClassSession $session): bool
    {
        return $actor->role === Role::Admin
            || ($actor->role === Role::Instructor && $actor->instructor !== null && $session->instructor_id === $actor->instructor->id);
    }
}
