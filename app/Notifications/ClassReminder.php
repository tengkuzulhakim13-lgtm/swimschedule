<?php

namespace App\Notifications;

use App\Models\ClassSession;

/**
 * The day-before reminder of one class (J5), for a member (their swimmers booked on it) or the
 * instructor (how many swimmers are booked). Kept in the notifications table with the class id,
 * which is also the record that this user was reminded of this class (no duplicates).
 * Only class details: never payment or bank details.
 */
class ClassReminder extends MemberMessage
{
    /** @param  list<string>|null  $swimmers  the member's swimmers on the class; null for the instructor */
    public function __construct(
        private readonly ClassSession $session,
        private readonly ?array $swimmers,
        private readonly int $booked = 0,
    ) {}

    public function title(): string
    {
        return 'Class reminder';
    }

    public function message(): string
    {
        $when = sprintf(
            'tomorrow, %s - %s at %s (%s)',
            $this->slot($this->session->session_date, $this->session->start_time),
            substr($this->session->end_time, 0, 5),
            $this->session->pool->name,
            $this->session->skillLevel->name,
        );

        if ($this->swimmers === null) {
            return "Reminder: you teach a class {$when}. Swimmers booked: {$this->booked}.";
        }

        return 'Reminder: '.implode(', ', $this->swimmers).' '.(count($this->swimmers) === 1 ? 'has' : 'have')." a class {$when}.";
    }

    protected function extra(): array
    {
        return ['class_session_id' => $this->session->id];
    }
}
