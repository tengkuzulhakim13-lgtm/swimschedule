<?php

namespace App\Notifications;

use App\Models\Payment;

/** The admin marked the member's package payment as paid (F14). */
class PaymentConfirmed extends MemberMessage
{
    public function __construct(private readonly Payment $payment) {}

    public function title(): string
    {
        return 'Payment received';
    }

    public function message(): string
    {
        return sprintf(
            'RM %s for %s (%s) is recorded as paid. Reference %s.',
            $this->payment->amount,
            $this->payment->enrolment->package->name,
            $this->payment->enrolment->swimmer->full_name,
            $this->payment->reference(),
        );
    }

    protected function extra(): array
    {
        return ['payment_id' => $this->payment->id];
    }
}
