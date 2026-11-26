<?php

namespace App\Enums;

/** Leave request status (leave_requests.status). */
enum LeaveStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
}
