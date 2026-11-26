<?php

namespace App\Enums;

/** Values of enrolments.status. */
enum EnrolmentStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
