<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** In-app notice to the admin: a member uploaded a proof of transfer that waits for the check (H10). No file names. */
class PaymentProofUploaded extends Notification
{
    use Queueable;

    public function __construct(private readonly Payment $payment) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Proof of transfer to check',
            'message' => sprintf(
                'Proof uploaded for %s (%s, %s), RM %s. Check the bank account, then mark it paid or reject it.',
                $this->payment->reference(),
                $this->payment->enrolment->swimmer->full_name,
                $this->payment->enrolment->package->name,
                $this->payment->amount,
            ),
            'payment_id' => $this->payment->id,
        ];
    }
}
