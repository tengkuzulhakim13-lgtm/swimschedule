<?php

namespace App\Enums;

/** Values of payments.status; only the admin sets paid. */
enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case PayLater = 'pay_later';
    case PendingVerification = 'pending_verification';
    case Paid = 'paid';

    /** The badge for this status; pending_verification shows "Waiting for check" (one label on every page, UX pass). */
    public function badge(): BadgeStatus
    {
        return match ($this) {
            self::Unpaid => BadgeStatus::Unpaid,
            self::PayLater => BadgeStatus::PayLater,
            self::PendingVerification => BadgeStatus::WaitingForCheck,
            self::Paid => BadgeStatus::Paid,
        };
    }
}
