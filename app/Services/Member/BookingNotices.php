<?php

namespace App\Services\Member;

use App\Enums\Role;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\BookingConfirmed;
use App\Notifications\PaymentCreated;
use App\Services\MemberNotifier;

/**
 * After a booking is confirmed (H5): the member is told in the app (and on Telegram when
 * linked, through MemberNotifier; the text is never logged) and the admin in the app.
 */
class BookingNotices
{
    public function __construct(private readonly MemberNotifier $notifier) {}

    public function confirmed(Payment $payment): void
    {
        $payment->load(['enrolment.package', 'enrolment.swimmer.member.user', 'enrolment.bookings.classSession']);

        $this->notifier->send($payment->enrolment->swimmer->member->user, new BookingConfirmed($payment));
        User::where('role', Role::Admin)->first()?->notify(new PaymentCreated($payment));
    }
}
