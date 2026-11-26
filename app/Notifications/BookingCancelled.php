<?php

namespace App\Notifications;

use App\Models\Booking;

/** The admin cancelled one of the member's bookings (F12). */
class BookingCancelled extends MemberMessage
{
    public function __construct(private readonly Booking $booking) {}

    public function title(): string
    {
        return 'Booking cancelled';
    }

    public function message(): string
    {
        $session = $this->booking->classSession;

        return sprintf(
            "%s's booking for the %s class on %s was cancelled by the club. Contact the club if you have questions.",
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
