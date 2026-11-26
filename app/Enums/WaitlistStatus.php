<?php

namespace App\Enums;

/** Values of waitlist_entries.status. */
enum WaitlistStatus: string
{
    case Waiting = 'waiting';
    case Offered = 'offered';
    case Removed = 'removed';
}
