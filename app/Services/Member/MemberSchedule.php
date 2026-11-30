<?php

namespace App\Services\Member;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\EnrolmentStatus;
use App\Models\Booking;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Swimmer;
use App\Services\EnrolmentService;
use App\Services\RescheduleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * My schedule (H6, Figma S5): the bookings of the signed-in member's own swimmers only.
 * - upcoming: booking and session not cancelled, starting from now (later today or a later date), earliest first;
 * - past: booking and session not cancelled, started before now, newest first;
 * - cancelled: the booking or its session is cancelled, newest first (the row is kept).
 * Each row gets class_number and is_final_test from EnrolmentService (computed, like the roster).
 */
class MemberSchedule
{
    public const TABS = ['upcoming', 'past', 'cancelled'];

    public function __construct(private readonly EnrolmentService $enrolments, private readonly RescheduleService $changes) {}

    public function bookings(Member $member, string $tab): Collection
    {
        $query = Booking::whereIn('bookings.swimmer_id', Swimmer::where('member_id', $member->id)->select('id'))
            ->join('class_sessions', 'class_sessions.id', '=', 'bookings.class_session_id')
            ->select('bookings.*')
            ->with(['swimmer', 'classSession.skillLevel', 'classSession.instructor', 'classSession.pool', 'enrolment.package', 'enrolment.bookings.classSession', 'rescheduleRequests']);

        $bookings = match ($tab) {
            'upcoming' => $this->active($this->fromNow($query, true))->orderBy('class_sessions.session_date')->orderBy('class_sessions.start_time'),
            'past' => $this->active($this->fromNow($query, false))->orderByDesc('class_sessions.session_date')->orderByDesc('class_sessions.start_time'),
            'cancelled' => $query->where(fn (Builder $q) => $q->where('bookings.status', BookingStatus::Cancelled)->orWhere('class_sessions.status', ClassSessionStatus::Cancelled))
                ->orderByDesc('class_sessions.session_date')->orderByDesc('class_sessions.start_time'),
        };

        return $bookings->orderBy('bookings.id')->get()->each(function (Booking $booking) {
            $booking->class_number = $this->enrolments->classNumber($booking);
            $booking->is_final_test = $booking->class_number !== null && $this->enrolments->isFinalTest($booking);
            $booking->changeable = $this->changes->refusal($booking) === null; // K3: before the notice cut-off
        });
    }

    /**
     * H11: the own swimmers' active enrolments that can still book classes, each with
     * classes_left (package's classes minus bookings not cancelled and not absent).
     */
    public function openEnrolments(Member $member): Collection
    {
        return Enrolment::whereIn('swimmer_id', Swimmer::where('member_id', $member->id)->select('id'))
            ->where('status', EnrolmentStatus::Active)
            ->with(['swimmer', 'package'])->orderBy('id')->get()
            ->each(fn (Enrolment $enrolment) => $enrolment->classes_left = $this->enrolments->classesLeft($enrolment))
            ->filter(fn (Enrolment $enrolment) => $enrolment->classes_left > 0)
            ->values();
    }

    private function active(Builder $query): Builder
    {
        return $query->where('bookings.status', '!=', BookingStatus::Cancelled)->where('class_sessions.status', '!=', ClassSessionStatus::Cancelled);
    }

    private function fromNow(Builder $query, bool $upcoming): Builder
    {
        $today = today()->toDateString();
        $time = now()->format('H:i:s');

        return $upcoming
            ? $query->where(fn (Builder $q) => $q->whereDate('class_sessions.session_date', '>', $today)
                ->orWhere(fn (Builder $q) => $q->whereDate('class_sessions.session_date', $today)->where('class_sessions.start_time', '>=', $time)))
            : $query->where(fn (Builder $q) => $q->whereDate('class_sessions.session_date', '<', $today)
                ->orWhere(fn (Builder $q) => $q->whereDate('class_sessions.session_date', $today)->where('class_sessions.start_time', '<', $time)));
    }
}
