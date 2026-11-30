<?php

namespace App\Enums;

/** The member's choice in booking step 3 (business rule 4): pay now by bank transfer, or pay later. */
enum PaymentChoice: string
{
    case PayNow = 'pay_now';
    case PayLater = 'pay_later';

    /** The status the package's one payment starts with. */
    public function status(): PaymentStatus
    {
        return match ($this) {
            self::PayNow => PaymentStatus::Unpaid,
            self::PayLater => PaymentStatus::PayLater,
        };
    }
}
