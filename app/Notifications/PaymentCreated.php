<?php

namespace App\Notifications;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** In-app notice to the admin: a member booked a package and its payment was created (H5). */
class PaymentCreated extends Notification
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
        $enrolment = $this->payment->enrolment;

        return [
            'title' => 'New package payment',
            'message' => sprintf(
                '%s booked %s for %s. Payment %s: RM %s, %s.',
                $enrolment->swimmer->member->full_name,
                $enrolment->package->name,
                $enrolment->swimmer->full_name,
                $this->payment->reference(),
                $this->payment->amount,
                $this->payment->status === PaymentStatus::PayLater ? 'pay later' : 'unpaid (pay now)',
            ),
            'payment_id' => $this->payment->id,
        ];
    }
}
