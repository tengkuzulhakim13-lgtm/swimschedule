<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\UserStatus;
use App\Models\ClassSession;
use App\Models\User;
use App\Notifications\ClassReminder;
use App\Services\Messaging\MessageSender;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

/**
 * J5: the day-before class reminders. For every scheduled (not cancelled) class on the given date,
 * the instructor and each member with a swimmer booked (booking not cancelled) get one Telegram
 * message, to their linked chat only. A user is reminded of a class once: the reminder is recorded
 * as a ClassReminder notification after Telegram took it, and a recorded reminder is never sent
 * again; a failed send is not recorded, so the next run tries again. One run at a time (cache lock).
 */
class ClassReminderService
{
    public function __construct(private readonly MessageSender $messages) {}

    /** @return array{sent: int, skipped: int, failed: int}|null null when another run is busy */
    public function sendFor(CarbonInterface $date): ?array
    {
        return Cache::lock('class-reminders', 600)->get(function () use ($date) {
            $counts = ['sent' => 0, 'skipped' => 0, 'failed' => 0];

            foreach ($this->sessions($date) as $session) {
                foreach ($this->recipients($session) as [$user, $reminder]) {
                    $counts[$this->remind($user, $session, $reminder)]++;
                }
            }

            return $counts;
        }) ?: null;
    }

    /** @return iterable<ClassSession> */
    private function sessions(CarbonInterface $date): iterable
    {
        return ClassSession::whereDate('session_date', $date->toDateString())
            ->where('status', ClassSessionStatus::Scheduled)
            ->with(['pool', 'skillLevel', 'instructor.user', 'bookings' => fn ($q) => $q
                ->where('status', '!=', BookingStatus::Cancelled)
                ->with('swimmer.member.user')])
            ->orderBy('start_time')->get();
    }

    /** @return list<array{User, ClassReminder}> the instructor, then one entry per member */
    private function recipients(ClassSession $session): array
    {
        $recipients = [[$session->instructor->user, new ClassReminder($session, null, $session->bookings->count())]];

        foreach ($session->bookings->groupBy(fn ($booking) => $booking->swimmer->member->user_id) as $bookings) {
            $names = $bookings->map(fn ($booking) => $booking->swimmer->full_name)->sort()->values()->all();
            $recipients[] = [$bookings->first()->swimmer->member->user, new ClassReminder($session, $names)];
        }

        return $recipients;
    }

    /** @return 'sent'|'skipped'|'failed' */
    private function remind(User $user, ClassSession $session, ClassReminder $reminder): string
    {
        if (blank($user->telegram_chat_id) || $user->telegram_linked_at === null
            || $user->status !== UserStatus::Active || $this->alreadyReminded($user, $session)) {
            return 'skipped';
        }

        if (! $this->messages->send($user->telegram_chat_id, 'SwimSchedule: '.$reminder->message())) {
            return 'failed';
        }

        $user->notify($reminder);

        return 'sent';
    }

    private function alreadyReminded(User $user, ClassSession $session): bool
    {
        return $user->notifications()
            ->where('type', ClassReminder::class)
            ->where('data->class_session_id', $session->id)
            ->exists();
    }
}
