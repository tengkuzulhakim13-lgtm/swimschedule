<?php

namespace App\Services\Member;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Swimmer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The member dashboard (H1, Figma S1), always for the signed-in member's own swimmers.
 * "Classes" = bookings that are not cancelled, on sessions that are not cancelled.
 * - Upcoming classes: those classes from now on (later today or a later date).
 * - Classes left: per active enrolment, the package's classes minus its classes that still
 *   count (not marked Absent: Present, upcoming, or past and not marked yet), never below 0.
 * - Attendance: Present out of the classes marked Present or Absent.
 * - Outstanding: payments not Paid (unpaid, pay later, waiting for the admin's check) of
 *   enrolments that are not cancelled.
 */
class MemberDashboardService
{
    public function __construct(private readonly Member $member) {}

    public function stats(): array
    {
        $enrolments = $this->activeEnrolments();
        $marked = $this->classes()->whereNotNull('attendance_status')->pluck('attendance_status');
        $outstanding = Payment::where('status', '!=', PaymentStatus::Paid)
            ->whereHas('enrolment', fn ($query) => $query->whereIn('swimmer_id', $this->swimmerIds())->where('status', '!=', EnrolmentStatus::Cancelled));

        return [
            'upcoming' => $this->fromNow()->count(),
            'next' => $this->upcoming(1)->first(),
            'classesLeft' => $enrolments->sum(fn (Enrolment $enrolment) => max(0, $enrolment->package->total_classes - $enrolment->used_classes)),
            'enrolments' => $enrolments,
            'present' => $marked->filter(fn ($status) => $status === AttendanceStatus::Present)->count(),
            'marked' => $marked->count(),
            'outstanding' => (string) $outstanding->sum('amount'),
            'outstandingCount' => $outstanding->count(),
        ];
    }

    /** The next classes from now, earliest first, with what the table shows. */
    public function upcoming(int $limit = 5): Collection
    {
        return $this->fromNow()
            ->join('class_sessions', 'class_sessions.id', '=', 'bookings.class_session_id')
            ->orderBy('class_sessions.session_date')->orderBy('class_sessions.start_time')->orderBy('bookings.id')
            ->select('bookings.*')
            ->with(['swimmer', 'classSession.skillLevel', 'classSession.instructor', 'classSession.pool'])
            ->limit($limit)
            ->get();
    }

    private function activeEnrolments(): Collection
    {
        return Enrolment::whereIn('swimmer_id', $this->swimmerIds())
            ->where('status', EnrolmentStatus::Active)
            ->with('package')
            ->withCount(['bookings as used_classes' => fn ($query) => $this->counted($query)
                ->where(fn ($query) => $query->whereNull('attendance_status')->orWhere('attendance_status', '!=', AttendanceStatus::Absent))])
            ->get();
    }

    private function fromNow(): Builder
    {
        return $this->classes()->whereHas('classSession', fn ($query) => $query
            ->where(fn ($query) => $query->whereDate('session_date', '>', today())
                ->orWhere(fn ($query) => $query->whereDate('session_date', today())->where('start_time', '>=', now()->format('H:i:s')))));
    }

    private function classes(): Builder
    {
        return $this->counted(Booking::whereIn('swimmer_id', $this->swimmerIds()));
    }

    /** Bookings that are not cancelled, on sessions that are not cancelled. */
    private function counted(Builder $query): Builder
    {
        return $query->where('bookings.status', '!=', BookingStatus::Cancelled)
            ->whereHas('classSession', fn ($query) => $query->where('status', '!=', ClassSessionStatus::Cancelled));
    }

    private function swimmerIds(): Builder
    {
        return Swimmer::where('member_id', $this->member->id)->select('id');
    }
}
