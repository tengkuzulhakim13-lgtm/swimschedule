<?php

namespace App\Enums;

/** Values of login_otps.purpose: login codes and password reset codes share one table. */
enum OtpPurpose: string
{
    case Login = 'login';
    case Reset = 'reset';
}
