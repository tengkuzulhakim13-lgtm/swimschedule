<?php

namespace App\Enums;

/** Values of announcements.audience. */
enum AnnouncementAudience: string
{
    case All = 'all';
    case Instructors = 'instructors';
    case Members = 'members';
}
