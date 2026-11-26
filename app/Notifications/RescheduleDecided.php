<?php

namespace App\Notifications;

use App\Models\RescheduleRequest;

/** The admin approved (booking moved) or rejected a member's reschedule request (F12). */
class RescheduleDecided extends MemberMessage
{
    public function __construct(private readonly RescheduleRequest $request, private readonly bool $approved) {}

    public function title(): string
    {
        return $this->approved ? 'Reschedule approved' : 'Reschedule not approved';
    }

    public function message(): string
    {
        $booking = $this->request->booking;
        $requested = $this->slot($this->request->requested_date, $this->request->requested_time);

        return $this->approved
            ? sprintf("%s's class has moved to %s.", $booking->swimmer->full_name, $requested)
            : sprintf("%s's request to move to %s was not approved. The booking stays on %s.", $booking->swimmer->full_name, $requested, $this->slot($booking->classSession->session_date, $booking->classSession->start_time));
    }

    protected function extra(): array
    {
        return ['reschedule_request_id' => $this->request->id, 'booking_id' => $this->request->booking_id];
    }
}
