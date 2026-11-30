<?php

namespace App\Notifications;

use App\Enums\PaymentStatus;
use App\Models\Payment;

/** The member confirmed a package booking (H5): the classes and the payment to make. */
class BookingConfirmed extends MemberMessage
{
    public function __construct(private readonly Payment $payment) {}

    public function title(): string
    {
        return 'Booking confirmed';
    }

    public function message(): string
    {
        $enrolment = $this->payment->enrolment;
        $first = $enrolment->bookings->map->classSession->sortBy(fn ($session) => [$session->session_date->toDateString(), $session->start_time])->first();

        return sprintf(
            '%s is booked on %d %s %s from %s. Payment %s: RM %s, %s.',
            $enrolment->swimmer->full_name,
            $enrolment->bookings->count(),
            $enrolment->package->name,
            $enrolment->bookings->count() === 1 ? 'class' : 'classes',
            $this->slot($first->session_date, $first->start_time),
            $this->payment->reference(),
            $this->payment->amount,
            $this->payment->status === PaymentStatus::PayLater ? 'pay later' : 'pay by bank transfer',
        );
    }

    protected function extra(): array
    {
        return ['payment_id' => $this->payment->id];
    }
}
