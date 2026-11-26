<?php

namespace App\Services;

use App\Models\PublicHoliday;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Reads the stored public holidays (the public_holidays table) for pages and forms.
 * It never calls the holidays API: only the sync (Phase J) does that.
 */
class HolidayLookup
{
    /** The holiday name on this date, or null (several on one day are joined). */
    public function nameOn(CarbonInterface|string $date): ?string
    {
        $names = PublicHoliday::whereDate('holiday_date', Carbon::parse($date))->orderBy('name')->pluck('name');

        return $names->isEmpty() ? null : $names->implode(', ');
    }

    /** @return array<string, string> Y-m-d => name for holidays from $from to $to */
    public function between(CarbonInterface $from, CarbonInterface $to): array
    {
        return PublicHoliday::whereDate('holiday_date', '>=', $from)
            ->whereDate('holiday_date', '<=', $to)
            ->orderBy('holiday_date')
            ->get()
            ->groupBy(fn (PublicHoliday $holiday) => $holiday->holiday_date->toDateString())
            ->map(fn ($holidays) => $holidays->pluck('name')->implode(', '))
            ->all();
    }
}
