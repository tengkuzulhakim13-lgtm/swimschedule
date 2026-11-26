<?php

namespace App\Services\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\Payment;
use App\Models\SkillLevel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The admin Reports page (F16), read-only, for one calendar month and optionally one skill level.
 * "Classes" are sessions in the month that are not cancelled; "bookings" are the bookings on
 * those classes that are not cancelled.
 * - Total bookings: those bookings (caption: cancelled bookings on the month's classes).
 * - Attendance rate: present / (present + absent) among those bookings with attendance marked.
 * - Class utilization: those bookings / the classes' total capacity.
 * - Revenue: payments with status paid and paid_at in the month (level: the package's level).
 */
class ReportService
{
    public function __construct(private readonly Carbon $month, private readonly ?int $level) {}

    /** All the numbers for the page, from one query over the month's classes plus three small ones. */
    public function build(): array
    {
        $classes = $this->classes();

        return [
            'stats' => $this->stats($classes),
            'weeks' => $this->weeks($classes),
            'workload' => $this->workload($classes),
            'summary' => $this->summary($classes),
        ];
    }

    private function classes(): Collection
    {
        $notCancelled = fn ($query) => $query->where('status', '!=', BookingStatus::Cancelled);

        return ClassSession::query()
            ->where('status', '!=', ClassSessionStatus::Cancelled)
            ->whereDate('session_date', '>=', $this->month)
            ->whereDate('session_date', '<=', $this->month->copy()->endOfMonth())
            ->when($this->level, fn ($query) => $query->where('skill_level_id', $this->level))
            ->withCount([
                'bookings as booked' => $notCancelled,
                'bookings as present' => fn ($query) => $notCancelled($query)->where('attendance_status', AttendanceStatus::Present),
                'bookings as absent' => fn ($query) => $notCancelled($query)->where('attendance_status', AttendanceStatus::Absent),
            ])
            ->get(['id', 'instructor_id', 'skill_level_id', 'session_date', 'capacity']);
    }

    private function stats(Collection $classes): array
    {
        $booked = (int) $classes->sum('booked');
        $marked = (int) ($classes->sum('present') + $classes->sum('absent'));
        $capacity = (int) $classes->sum('capacity');
        $paid = Payment::where('status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [$this->month, $this->month->copy()->endOfMonth()])
            ->when($this->level, fn ($query) => $query->whereHas('enrolment.package', fn ($query) => $query->where('skill_level_id', $this->level)));

        return [
            'bookings' => $booked,
            'cancelled' => Booking::where('status', BookingStatus::Cancelled)->whereIn('class_session_id', $classes->pluck('id'))->count(),
            'present' => (int) $classes->sum('present'),
            'marked' => $marked,
            'attendance' => $marked === 0 ? null : (int) round($classes->sum('present') / $marked * 100),
            'capacity' => $capacity,
            'utilization' => $capacity === 0 ? null : (int) round($booked / $capacity * 100),
            'revenue' => number_format((float) (clone $paid)->sum('amount'), 2),
            'paid' => $paid->count(),
        ];
    }

    /** @return list<array{label: string, value: int}> Monday-to-Sunday weeks that touch the month */
    private function weeks(Collection $classes): array
    {
        $weeks = [];
        $end = $this->month->copy()->endOfMonth();

        for ($start = $this->month->copy()->startOfWeek(Carbon::MONDAY); $start->lte($end); $start->addWeek()) {
            $weekEnd = $start->copy()->endOfWeek(Carbon::SUNDAY);
            $weeks[] = [
                'label' => $start->format('j M'),
                'value' => (int) $classes->filter(fn ($class) => $class->session_date->between($start, $weekEnd))->sum('booked'),
            ];
        }

        return $weeks;
    }

    /** @return list<array{name: string, classes: int}> every instructor, busiest first */
    private function workload(Collection $classes): array
    {
        $counts = $classes->countBy('instructor_id');

        return Instructor::orderBy('full_name')->get(['id', 'full_name'])
            ->map(fn (Instructor $instructor) => ['name' => $instructor->full_name, 'classes' => (int) ($counts[$instructor->id] ?? 0)])
            ->sortByDesc('classes')->values()->all();
    }

    /** @return list<array{level: string, sessions: int, booked: int, present: int, absent: int, rate: ?int}> */
    private function summary(Collection $classes): array
    {
        return SkillLevel::orderBy('id')->when($this->level, fn ($query) => $query->whereKey($this->level))->get(['id', 'name'])
            ->map(function (SkillLevel $level) use ($classes) {
                $rows = $classes->where('skill_level_id', $level->id);
                $marked = $rows->sum('present') + $rows->sum('absent');

                return [
                    'level' => $level->name,
                    'sessions' => $rows->count(),
                    'booked' => (int) $rows->sum('booked'),
                    'present' => (int) $rows->sum('present'),
                    'absent' => (int) $rows->sum('absent'),
                    'rate' => $marked === 0 ? null : (int) round($rows->sum('present') / $marked * 100),
                ];
            })->all();
    }
}
