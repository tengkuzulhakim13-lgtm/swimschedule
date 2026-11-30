<?php

namespace App\Notifications;

use App\Models\RescheduleRequest;

/** The member asked to move a class (H7); the request waits for the club's decision (F12). */
class RescheduleRequested extends MemberMessage
{
    public function __construct(private readonly RescheduleRequest $request) {}

    public function title(): string
    {
        return 'Reschedule requested';
    }

    public function message(): string
    {
        $session = $this->request->booking->classSession;

        return sprintf(
            "Your request to move %s's %s class on %s to %s was sent to the club. You will be told when it is decided.",
            $this->request->booking->swimmer->full_name,
            $session->skillLevel->name,
            $this->slot($session->session_date, $session->start_time),
            $this->slot($this->request->requested_date, $this->request->requested_time),
        );
    }

    protected function extra(): array
    {
        return ['booking_id' => $this->request->booking_id, 'reschedule_request_id' => $this->request->id];
    }
}
