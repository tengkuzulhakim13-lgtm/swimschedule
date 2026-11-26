<?php

namespace App\Enums;

/** Values of reschedule_requests.status. */
enum RescheduleStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
