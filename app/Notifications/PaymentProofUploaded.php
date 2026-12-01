<?php

namespace App\Notifications;

use App\Models\Payment;

/**
 * To the admin: a member uploaded a proof of transfer that waits for the check (H10, J8). In the app
 * always, and on Telegram when the admin linked it (through MemberNotifier). Only the reference,
 * swimmer, package and amount: never bank details or file names.
 */
class PaymentProofUploaded extends MemberMessage
{
    public function __construct(private readonly Payment $payment) {}

    public function title(): string
    {
        return 'Proof of transfer to check';
    }

    public function message(): string
    {
        return sprintf(
            'Proof uploaded for %s (%s, %s), RM %s. Check the bank account, then mark it paid or reject it.',
            $this->payment->reference(),
            $this->payment->enrolment->swimmer->full_name,
            $this->payment->enrolment->package->name,
            $this->payment->amount,
        );
    }

    protected function extra(): array
    {
        return ['payment_id' => $this->payment->id];
    }
}
