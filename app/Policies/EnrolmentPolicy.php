<?php

namespace App\Policies;

use App\Enums\EnrolmentStatus;
use App\Enums\Role;
use App\Models\Enrolment;
use App\Models\User;
use App\Services\EnrolmentService;

/** Enrolments (packages a swimmer takes). A member books more classes (H11) only for an own swimmer's active enrolment that has room. */
class EnrolmentPolicy
{
    public function __construct(private readonly EnrolmentService $enrolments) {}

    public function bookMore(User $actor, Enrolment $enrolment): bool
    {
        return $actor->role === Role::Member
            && $actor->member !== null
            && $enrolment->swimmer?->member_id === $actor->member->id
            && $enrolment->status === EnrolmentStatus::Active
            && $this->enrolments->classesLeft($enrolment) > 0;
    }
}
