<?php

namespace App\Enums;

/** Values of payments.status; only the admin sets paid. */
enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case PayLater = 'pay_later';
    case PendingVerification = 'pending_verification';
    case Paid = 'paid';
}
