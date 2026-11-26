<?php

namespace App\Enums;

/** Class session status (class_sessions.status). */
enum ClassSessionStatus: string
{
    case Scheduled = 'scheduled';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
}
