<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Enrolment;
use Illuminate\Support\Collection;

/**
 * Class numbers and the final test of an enrolment (computed, never stored). An enrolment's
 * classes are its bookings that are not cancelled, ordered by the session's date and start
 * time (then booking id). "Class N of M": N = the booking's place in that order, M = the
 * package's number of classes. The final test is the last booking in that order.
 * Needs enrolment.package and enrolment.bookings.classSession loaded (or loads them).
 */
class EnrolmentService
{
    /** The enrolment's classes in order. */
    public function classes(Enrolment $enrolment): Collection
    {
        $enrolment->loadMissing(['bookings.classSession', 'package']);

        return $enrolment->bookings
            ->filter(fn (Booking $booking) => $booking->status !== BookingStatus::Cancelled)
            ->sortBy(fn (Booking $booking) => [$booking->classSession->session_date->toDateString(), $booking->classSession->start_time, $booking->id])
            ->values();
    }

    /** 1-based class number, or null for a cancelled booking. */
    public function classNumber(Booking $booking): ?int
    {
        $position = $this->classes($booking->enrolment)->search(fn (Booking $class) => $class->id === $booking->id);

        return $position === false ? null : $position + 1;
    }

    public function isFinalTest(Booking $booking): bool
    {
        return $this->classes($booking->enrolment)->last()?->id === $booking->id;
    }

    /**
     * How many more classes the enrolment may book (H11, business rule 16): the package's classes
     * minus its bookings that are not cancelled and not marked Absent (a missed class can be
     * booked again), never below 0.
     */
    public function classesLeft(Enrolment $enrolment): int
    {
        $counted = $enrolment->bookings()
            ->where('status', '!=', BookingStatus::Cancelled)
            ->where(fn ($query) => $query->whereNull('attendance_status')->orWhere('attendance_status', '!=', AttendanceStatus::Absent))
            ->count();

        return max(0, $this->totalClasses($enrolment) - $counted);
    }

    /** The package's number of classes (the "of 10"). */
    public function totalClasses(Enrolment $enrolment): int
    {
        return $enrolment->loadMissing('package')->package->total_classes;
    }
}
