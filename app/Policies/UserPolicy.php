<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;

/**
 * User management (Admin02). Only the admin manages accounts, and only instructor and
 * member accounts: the admin account itself is never approved, edited, deactivated or
 * deleted through these pages (one-admin rule).
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }

    public function update(User $actor, User $target): bool
    {
        return $this->manages($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $this->manages($actor, $target);
    }

    /** Approve or reject a registration that is still waiting. */
    public function review(User $actor, User $target): bool
    {
        return $this->manages($actor, $target) && $target->status === UserStatus::Pending;
    }

    public function deactivate(User $actor, User $target): bool
    {
        return $this->manages($actor, $target) && $target->status === UserStatus::Active;
    }

    public function activate(User $actor, User $target): bool
    {
        return $this->manages($actor, $target) && $target->status === UserStatus::Inactive;
    }

    private function manages(User $actor, User $target): bool
    {
        return $actor->role === Role::Admin
            && in_array($target->role, [Role::Instructor, Role::Member], true);
    }
}
