<?php

namespace App\Services\Instructor;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Services\HolidayLookup;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * My schedule (G4, Figma I3): one instructor's own sessions in a week (Monday to Sunday) or
 * a month, also cancelled ones (shown as cancelled), and the stored public holidays.
 */
class ScheduleService
{
    public function __construct(private readonly HolidayLookup $holidays) {}

    /** @return array{0: Carbon, 1: Carbon} the first and last day the view covers */
    public function period(string $view, Carbon $day): array
    {
        return $view === 'week'
            ? [$day->copy()->startOfWeek(Carbon::MONDAY), $day->copy()->endOfWeek(Carbon::SUNDAY)->startOfDay()]
            : [$day->copy()->startOfMonth(), $day->copy()->endOfMonth()->startOfDay()];
    }

    public function sessions(Instructor $instructor, Carbon $from, Carbon $to): Collection
    {
        return ClassSession::where('instructor_id', $instructor->id)
            ->whereDate('session_date', '>=', $from)
            ->whereDate('session_date', '<=', $to)
            ->with(['pool', 'skillLevel'])
            ->withCount(['bookings' => fn ($query) => $query->where('status', '!=', BookingStatus::Cancelled)])
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();
    }

    /** @return array<string, string> Y-m-d => holiday name */
    public function holidays(Carbon $from, Carbon $to): array
    {
        return $this->holidays->between($from, $to);
    }

    /** Week grid events: one per session at its start time. */
    public function weekEvents(Collection $sessions): array
    {
        return $sessions->map(fn (ClassSession $session) => [
            'date' => $session->session_date->toDateString(),
            'time' => substr($session->start_time, 0, 5),
            'title' => $session->skillLevel->name,
            'subtitle' => $session->status === ClassSessionStatus::Cancelled ? 'Cancelled · '.$session->pool->name : $session->pool->name,
            'cancelled' => $session->status === ClassSessionStatus::Cancelled,
        ])->all();
    }

    /** @return list<string> the week grid's time rows: the sessions' start times, or 4 PM and 5 PM when there are none */
    public function weekTimes(Collection $sessions): array
    {
        $times = $sessions->map(fn (ClassSession $session) => substr($session->start_time, 0, 5))->unique()->sort()->values()->all();

        return $times === [] ? ['16:00', '17:00'] : $times;
    }

    /** @return array<string, list<string>> Y-m-d => labels for the month calendar ("16:00 Beginner", "(cancelled)") */
    public function monthLabels(Collection $sessions): array
    {
        return $sessions->groupBy(fn (ClassSession $session) => $session->session_date->toDateString())
            ->map(fn ($day) => $day->map(fn (ClassSession $session) => substr($session->start_time, 0, 5).' '.$session->skillLevel->name
                .($session->status === ClassSessionStatus::Cancelled ? ' (cancelled)' : ''))->all())
            ->all();
    }
}
