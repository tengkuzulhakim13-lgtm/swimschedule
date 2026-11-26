<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Base for in-app notifications to a member about their bookings and payments. Stored in
 * the notifications table as {title, message}; MemberNotifier sends the same message to
 * Telegram when the member linked it.
 */
abstract class MemberMessage extends Notification
{
    use Queueable;

    abstract public function title(): string;

    abstract public function message(): string;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title(), 'message' => $this->message(), ...$this->extra()];
    }

    /** Extra ids kept with the notification (for later links). @return array<string, int> */
    protected function extra(): array
    {
        return [];
    }

    /** "Thu 26 Nov 2026, 16:00" for a date and a "HH:MM[:SS]" time. */
    protected function slot($date, string $time): string
    {
        return $date->format('D j M Y').', '.substr($time, 0, 5);
    }
}
