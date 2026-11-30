<?php

namespace App\Notifications;

use App\Models\Booking;

/** The member cancelled one of their swimmer's classes (H7). */
class BookingCancelledByMember extends MemberMessage
{
    public function __construct(private readonly Booking $booking) {}

    public function title(): string
    {
        return 'Class cancelled';
    }

    public function message(): string
    {
        $session = $this->booking->classSession;

        return sprintf(
            "%s's %s class on %s is cancelled. The seat is freed.",
            $this->booking->swimmer->full_name,
            $session->skillLevel->name,
            $this->slot($session->session_date, $session->start_time),
        );
    }

    protected function extra(): array
    {
        return ['booking_id' => $this->booking->id];
    }
}
