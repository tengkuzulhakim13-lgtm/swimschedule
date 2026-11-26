<?php

namespace App\Policies;

use App\Enums\RescheduleStatus;
use App\Enums\Role;
use App\Models\RescheduleRequest;
use App\Models\User;

/** Reschedule requests (Admin06): only the admin approves or rejects, and only while the request is pending. */
class RescheduleRequestPolicy
{
    public function decide(User $actor, RescheduleRequest $request): bool
    {
        return $actor->role === Role::Admin && $request->status === RescheduleStatus::Pending;
    }
}
