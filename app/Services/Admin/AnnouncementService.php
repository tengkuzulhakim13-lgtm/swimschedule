<?php

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\Announcement;
use Illuminate\Database\Eloquent\Collection;

/**
 * Announcements (F15). The admin is the author; members and instructors read the ones for
 * their audience on /notifications (NotificationService). No Telegram broadcast is sent.
 */
class AnnouncementService
{
    /** Every announcement, newest first. */
    public function published(): Collection
    {
        return Announcement::query()->latest()->latest('id')->get();
    }

    /** @param  array{title: string, message: string, event_date?: ?string, audience: string}  $data */
    public function publish(array $data, Admin $author): Announcement
    {
        return $author->announcements()->create($data);
    }

    /** @param  array{title: string, message: string, event_date?: ?string, audience: string}  $data */
    public function update(Announcement $announcement, array $data): void
    {
        $announcement->update([...$data, 'event_date' => $data['event_date'] ?? null]);
    }

    public function delete(Announcement $announcement): void
    {
        $announcement->delete();
    }

    /** Active until its event date has passed (no event date: always active). Not stored. */
    public static function isActive(Announcement $announcement): bool
    {
        return $announcement->event_date === null || $announcement->event_date->gte(today());
    }
}
