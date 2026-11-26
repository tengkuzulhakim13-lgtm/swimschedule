<?php

namespace App\Notifications;

use App\Models\ClassSession;

/** A class the member's swimmer(s) were booked on was cancelled by the admin (F9). */
class SessionCancelled extends MemberMessage
{
    /** @param  list<string>  $swimmers  names of this member's swimmers booked on the session */
    public function __construct(private readonly ClassSession $session, private readonly array $swimmers) {}

    public function title(): string
    {
        return 'Class cancelled';
    }

    public function message(): string
    {
        $session = $this->session;

        return sprintf(
            'The %s class on %s - %s at %s is cancelled. Booked: %s. The club will contact you about the booking.',
            $session->skillLevel->name,
            $this->slot($session->session_date, $session->start_time),
            substr($session->end_time, 0, 5),
            $session->pool->name,
            implode(', ', $this->swimmers),
        );
    }

    protected function extra(): array
    {
        return ['class_session_id' => $this->session->id];
    }
}
