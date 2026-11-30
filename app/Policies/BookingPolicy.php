<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\User;

/**
 * Booking management (Admin06). The admin sees every booking, reschedule request and
 * waitlist entry, and edits or cancels a booking that is not cancelled yet (at any time;
 * the one-day rule applies to members, Phase I).
 */
class BookingPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === Role::Admin;
    }

    /** Not once attendance is marked: moving an attended class would rewrite the swimmer's history. */
    public function update(User $actor, Booking $booking): bool
    {
        return $actor->role === Role::Admin
            && $booking->status !== BookingStatus::Cancelled
            && $booking->attendance_status === null;
    }

    public function cancel(User $actor, Booking $booking): bool
    {
        return $actor->role === Role::Admin && $booking->status !== BookingStatus::Cancelled;
    }

    /**
     * A member asks to reschedule or cancels one of their own swimmers' bookings (H7): not one that
     * is cancelled, already has attendance, or is on a cancelled session. The timing rule (the class
     * has not started; the one-day rule in Phase I) is RescheduleService::ensureCanChange.
     */
    public function change(User $actor, Booking $booking): bool
    {
        return $actor->role === Role::Member
            && $actor->member !== null
            && $booking->swimmer?->member_id === $actor->member->id
            && $booking->status !== BookingStatus::Cancelled
            && $booking->attendance_status === null
            && $booking->classSession?->status !== ClassSessionStatus::Cancelled;
    }
}
