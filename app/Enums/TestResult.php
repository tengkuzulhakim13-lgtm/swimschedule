<?php

namespace App\Enums;

/** Values of bookings.test_result, set only on the enrolment's final test class. */
enum TestResult: string
{
    case Passed = 'passed';
    case NotPassed = 'not_passed';
}
