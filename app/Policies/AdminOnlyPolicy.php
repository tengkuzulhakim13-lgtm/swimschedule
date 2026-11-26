<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Reference data that only the admin lists, adds and edits (class setup: skill levels,
 * pools and packages). There is no delete in the plan, so there is no delete ability.
 */
abstract class AdminOnlyPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }

    public function create(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }

    public function update(User $actor, Model $model): bool
    {
        return $actor->role === Role::Admin;
    }
}
