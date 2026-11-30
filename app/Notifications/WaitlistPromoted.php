<?php

namespace App\Notifications;

use App\Models\Booking;

/** K2: a seat freed up and the waiting swimmer was booked automatically (in the app and on Telegram). */
class WaitlistPromoted extends MemberMessage
{
    public function __construct(private readonly Booking $booking) {}

    public function title(): string
    {
        return 'Waitlist: you have a place';
    }

    public function message(): string
    {
        $session = $this->booking->classSession;

        return sprintf(
            'A seat opened up, so %s is now booked on the %s class on %s.',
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
