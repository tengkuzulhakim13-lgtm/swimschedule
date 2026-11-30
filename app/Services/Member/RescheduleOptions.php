<?php

namespace App\Services\Member;

use App\Models\Booking;
use App\Models\ClassSession;
use Illuminate\Database\Eloquent\Collection;

/**
 * The classes a member can ask to move a booking to (H7): the same rules as booking step 2
 * (AvailableSessions: scheduled, future, the package's skill level, an active instructor), minus
 * the booking's own class, classes the swimmer already has a booking row on, and full classes.
 */
class RescheduleOptions
{
    public function __construct(private readonly AvailableSessions $sessions) {}

    public function for(Booking $booking): Collection
    {
        $booking->loadMissing('enrolment.package');
        $taken = $booking->swimmer->bookings()->pluck('class_session_id')->all();

        return $this->sessions->list($booking->enrolment->package)
            ->reject(fn (ClassSession $session) => in_array($session->id, $taken, true) || $session->booked_count >= $session->capacity)
            ->values();
    }

    public function find(Booking $booking, int $sessionId): ?ClassSession
    {
        return $this->for($booking)->firstWhere('id', $sessionId);
    }

    /** @return array<string, string> Y-m-d => holiday name */
    public function holidays(Collection $sessions): array
    {
        return $this->sessions->holidays($sessions);
    }
}
