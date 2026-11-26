<?php

namespace App\Services\Instructor;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Instructor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * The instructor dashboard (G1, Figma I1), always for one instructor's own classes
 * ("classes" = their sessions that are not cancelled):
 * - Classes this week: their classes Monday to Sunday of this week (caption: on how many days).
 * - Swimmers: different swimmers with a booking (not cancelled) in their classes from today on.
 * - Attendance to mark: their classes before today that still have a booking without attendance.
 * - Next class: their first class from now on (start time today or a later date).
 */
class InstructorDashboardService
{
    public function __construct(private readonly Instructor $instructor) {}

    public function stats(): array
    {
        $week = $this->classes()->whereDate('session_date', '>=', today()->startOfWeek(Carbon::MONDAY))
            ->whereDate('session_date', '<=', today()->endOfWeek(Carbon::SUNDAY))->get(['session_date']);

        return [
            'week' => $week->count(),
            'weekDays' => $week->map(fn ($class) => $class->session_date->toDateString())->unique()->count(),
            'swimmers' => Booking::where('status', '!=', BookingStatus::Cancelled)
                ->whereIn('class_session_id', $this->classes()->whereDate('session_date', '>=', today())->select('id'))
                ->distinct()->count('swimmer_id'),
            'toMark' => $this->classes()->whereDate('session_date', '<', today())
                ->whereHas('bookings', fn ($query) => $query->where('status', '!=', BookingStatus::Cancelled)->whereNull('attendance_status'))
                ->count(),
            'next' => $this->fromNow()->with('pool')->first(),
        ];
    }

    /** The next five classes from now, with their bookings counted. */
    public function upcoming(): Collection
    {
        return $this->fromNow()
            ->with(['pool', 'skillLevel'])
            ->withCount(['bookings' => fn ($query) => $query->where('status', '!=', BookingStatus::Cancelled)])
            ->limit(5)
            ->get();
    }

    private function fromNow(): Builder
    {
        return $this->classes()
            ->where(fn ($query) => $query->whereDate('session_date', '>', today())
                ->orWhere(fn ($query) => $query->whereDate('session_date', today())->where('start_time', '>=', now()->format('H:i:s'))))
            ->orderBy('session_date')
            ->orderBy('start_time');
    }

    private function classes(): Builder
    {
        return ClassSession::where('instructor_id', $this->instructor->id)->where('status', '!=', ClassSessionStatus::Cancelled);
    }
}
