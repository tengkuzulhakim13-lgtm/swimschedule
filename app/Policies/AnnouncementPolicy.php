<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\User;

/** Announcements (Admin08): only the admin lists, publishes, edits and deletes them. Everyone reads theirs on /notifications. */
class AnnouncementPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }

    public function create(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }

    public function update(User $actor, Announcement $announcement): bool
    {
        return $actor->role === Role::Admin;
    }

    public function delete(User $actor, Announcement $announcement): bool
    {
        return $actor->role === Role::Admin;
    }
}
