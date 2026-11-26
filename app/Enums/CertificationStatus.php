<?php

namespace App\Enums;

use Carbon\CarbonInterface;

/**
 * Whether an instructor's certification is still valid (computed from the expiry date,
 * never stored). "Expiring soon" = within config('swimschedule.certification_expiring_days').
 */
enum CertificationStatus: string
{
    case Valid = 'valid';
    case ExpiringSoon = 'expiring_soon';
    case Expired = 'expired';

    public static function forExpiry(CarbonInterface $expiry): self
    {
        return match (true) {
            $expiry->lt(today()) => self::Expired,
            $expiry->lte(today()->addDays(config('swimschedule.certification_expiring_days'))) => self::ExpiringSoon,
            default => self::Valid,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'valid',
            self::ExpiringSoon => 'expiring soon',
            self::Expired => 'expired',
        };
    }

    /** The badge shown next to a certification. */
    public function badge(): BadgeStatus
    {
        return match ($this) {
            self::Valid => BadgeStatus::Active,
            self::ExpiringSoon => BadgeStatus::Pending,
            self::Expired => BadgeStatus::Inactive,
        };
    }
}
