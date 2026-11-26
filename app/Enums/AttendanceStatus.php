<?php

namespace App\Enums;

/** Values of bookings.attendance_status. */
enum AttendanceStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
}
