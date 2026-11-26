<?php

namespace App\Services;

use App\Enums\AnnouncementAudience;
use App\Enums\Role;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * The notifications page (E2). Notifications are always read through the user's own
 * relation, so nobody sees or marks another account's rows. Announcements are filtered
 * by audience: instructors see "all" and "instructors", members "all" and "members";
 * the admin, who writes them, sees every announcement.
 *
 * A notification's data holds "title" and "message" (the notification classes come later).
 */
class NotificationService
{
    /** How many of the newest notifications the page shows. */
    public const PAGE_SIZE = 50;

    public function notificationsFor(User $user): Collection
    {
        return $user->notifications()->limit(self::PAGE_SIZE)->get();
    }

    public function unreadCount(User $user): int
    {
        return $user->unreadNotifications()->count();
    }

    public function announcementsFor(User $user): Collection
    {
        return Announcement::query()
            ->whereIn('audience', $this->audiencesFor($user->role))
            ->latest()
            ->latest('id')
            ->get();
    }

    /** Marks every unread notification of this user as read; returns how many changed. */
    public function markAllRead(User $user): int
    {
        return $user->unreadNotifications()->update(['read_at' => now()]);
    }

    /** @return list<AnnouncementAudience> */
    private function audiencesFor(?Role $role): array
    {
        return match ($role) {
            Role::Admin => AnnouncementAudience::cases(),
            Role::Instructor => [AnnouncementAudience::All, AnnouncementAudience::Instructors],
            Role::Member => [AnnouncementAudience::All, AnnouncementAudience::Members],
            default => [AnnouncementAudience::All],
        };
    }
}
