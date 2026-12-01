<?php

namespace App\Enums;

/**
 * Every status a badge can show (implementation plan B6), with its label and colour.
 * Colours follow the Figma screens: green = done/good, amber = waiting, red = refused/problem.
 */
enum BadgeStatus: string
{
    case Confirmed = 'confirmed';
    case Pending = 'pending';
    case Paid = 'paid';
    case Unpaid = 'unpaid';
    case PayLater = 'pay_later';
    case Full = 'full';
    case Waitlist = 'waitlist';
    case Cancelled = 'cancelled';
    case Present = 'present';
    case Absent = 'absent';
    case Active = 'active';
    case Inactive = 'inactive';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Conflict = 'conflict';
    case WaitingForCheck = 'waiting_for_check';

    public function label(): string
    {
        return match ($this) {
            self::PayLater => 'Pay later',
            self::WaitingForCheck => 'Waiting for check',
            default => ucfirst($this->value),
        };
    }

    public function tone(): BadgeTone
    {
        return match ($this) {
            self::Confirmed, self::Paid, self::Present, self::Active, self::Approved => BadgeTone::Success,
            self::Pending, self::PayLater, self::Full, self::Waitlist, self::WaitingForCheck => BadgeTone::Warning,
            self::Unpaid, self::Cancelled, self::Absent, self::Inactive, self::Rejected, self::Conflict => BadgeTone::Danger,
        };
    }
}
