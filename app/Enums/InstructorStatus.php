<?php

namespace App\Enums;

/** Instructor profile status (instructors.status). */
enum InstructorStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
