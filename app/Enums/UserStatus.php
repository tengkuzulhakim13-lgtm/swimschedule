<?php

namespace App\Enums;

/** Account status (users.status); the admin approves pending registrations. */
enum UserStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Inactive = 'inactive';
}
