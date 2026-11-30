<?php

namespace App\Notifications;

use App\Models\Enrolment;

/** The member booked more classes for an existing package (H11); no new payment. */
class ClassesAdded extends MemberMessage
{
    public function __construct(private readonly Enrolment $enrolment, private readonly int $added) {}

    public function title(): string
    {
        return 'Classes added';
    }

    public function message(): string
    {
        return sprintf(
            '%d more %s booked for %s on %s. No new payment is needed; the last class by date is the final test.',
            $this->added,
            $this->added === 1 ? 'class is' : 'classes are',
            $this->enrolment->swimmer->full_name,
            $this->enrolment->package->name,
        );
    }

    protected function extra(): array
    {
        return ['enrolment_id' => $this->enrolment->id];
    }
}
