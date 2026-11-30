<?php

namespace App\Services\Admin;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Exceptions\BookingMoveRefused;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Services\ConflictChecker;
use App\Services\WaitlistService;

/**
 * Moves a booking to another class session (admin edit and approved reschedule, F12).
 * Must run inside a database transaction: the target session row is locked
 * (lockForUpdate) before its seats are counted, so two moves cannot take the last seat.
 * Only "scheduled" sessions with a free seat are accepted, and never one that overlaps another
 * class the swimmer has booked (K1). The seat the booking leaves goes to the class's waitlist in the
 * same transaction (K2).
 */
class BookingMover
{
    public function __construct(private readonly ConflictChecker $conflicts, private readonly WaitlistService $waitlist) {}

    /** @throws BookingMoveRefused */
    public function moveInto(Booking $booking, int $sessionId): void
    {
        if ($booking->class_session_id === $sessionId) {
            return;
        }

        $target = ClassSession::whereKey($sessionId)->lockForUpdate()->first()
            ?? throw new BookingMoveRefused(__('That class session no longer exists.'));
        $slot = $target->session_date->format('D j M Y').' '.substr($target->start_time, 0, 5);

        if ($target->status !== ClassSessionStatus::Scheduled) {
            throw new BookingMoveRefused(__('The class on :slot is :status, so the booking cannot move there.', ['slot' => $slot, 'status' => $target->status->value]));
        }

        if ($target->bookings()->where('swimmer_id', $booking->swimmer_id)->exists()) {
            throw new BookingMoveRefused(__('The swimmer already has a booking on the class on :slot.', ['slot' => $slot]));
        }

        if ($target->bookings()->where('status', '!=', BookingStatus::Cancelled)->count() >= $target->capacity) {
            throw new BookingMoveRefused(__('The class on :slot is full, so the booking cannot move there.', ['slot' => $slot]));
        }

        if ($clash = $this->conflicts->swimmerClash($booking->swimmer, $target, ignoreBookingId: $booking->id)) {
            throw new BookingMoveRefused(__('The class on :slot overlaps the swimmer\'s class on :other, so the booking cannot move there.', ['slot' => $slot, 'other' => $clash->session_date->format('D j M Y').' '.substr($clash->start_time, 0, 5)]));
        }

        $left = $booking->classSession;
        $booking->class_session_id = $target->id;
        $booking->save();

        $this->waitlist->fillFreedSeats($left);
    }
}
