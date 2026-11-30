<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\SwimmerCertificate;
use App\Models\User;

/** Certificates (H12, business rule 17): a member opens only the certificates of the swimmers on their own account. */
class SwimmerCertificatePolicy
{
    public function view(User $actor, SwimmerCertificate $certificate): bool
    {
        return $actor->role === Role::Member
            && $actor->member !== null
            && $certificate->swimmer?->member_id === $actor->member->id;
    }
}
