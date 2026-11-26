<?php

namespace App\Policies;

use App\Enums\BookingStatus;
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
}
