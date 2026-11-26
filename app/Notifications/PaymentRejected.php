<?php

namespace App\Notifications;

use App\Models\Payment;

/** The admin rejected the member's proof of transfer; the payment is unpaid again (F14). */
class PaymentRejected extends MemberMessage
{
    public function __construct(private readonly Payment $payment) {}

    public function title(): string
    {
        return 'Proof of payment not accepted';
    }

    public function message(): string
    {
        return sprintf(
            'The proof for %s (%s, reference %s) was not accepted: %s Please upload a new proof.',
            $this->payment->enrolment->package->name,
            $this->payment->enrolment->swimmer->full_name,
            $this->payment->reference(),
            rtrim($this->payment->admin_note, '.').'.',
        );
    }

    protected function extra(): array
    {
        return ['payment_id' => $this->payment->id];
    }
}
