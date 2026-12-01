<?php

namespace App\Services;

use App\Services\Holidays\HolidayData;
use App\Services\Holidays\HolidayFetchResult;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Reads one year of Malaysian public holidays from the Malaysia Holiday API (Http facade, no key):
 * GET {base_url}/api/v1/holidays?year=YYYY returns {"data": [{name, date, day_name, state_codes,
 * is_subject_to_change}], "meta": {...}}. The whole year is fetched and filtered here: a holiday is
 * kept when it applies to the club's state (config services.holidays.state_code, SGR) or is
 * nationwide (all 16 state and territory codes, or a "national" scope).
 *
 * Never throws: every problem is a failure result with a clear message. A year with no holidays
 * for the state also counts as failed, so a broken answer can never empty the stored table.
 * Only the sync calls this; pages read public_holidays.
 */
class HolidayService
{
    public const SOURCE = 'Malaysia Holiday API';

    /** Every state and federal territory code the API uses; listing all of them = nationwide. */
    private const ALL_CODES = ['JHR', 'KDH', 'KTN', 'KUL', 'LBN', 'MLK', 'NSN', 'PHG', 'PJY', 'PLS', 'PNG', 'PRK', 'SBH', 'SGR', 'SWK', 'TRG'];

    public function fetchYear(int $year): HolidayFetchResult
    {
        try {
            $response = Http::baseUrl(config('services.holidays.base_url'))
                ->timeout(config('services.holidays.timeout'))
                ->acceptJson()
                ->get('/api/v1/holidays', ['year' => $year]);
        } catch (Throwable) {
            return $this->failed($year, 'the holidays API could not be reached', null);
        }

        if (! $response->successful()) {
            return $this->failed($year, "the holidays API answered with an error (HTTP {$response->status()})", $response->status());
        }

        $items = $response->json('data');
        if (! is_array($items)) {
            return $this->failed($year, 'the holidays API sent an answer in an unexpected format', $response->status());
        }

        $holidays = $this->keep($items, $year);
        if ($holidays === []) {
            return $this->failed($year, "the holidays API has no holidays for {$this->state()} in {$year}", $response->status());
        }

        return HolidayFetchResult::success(self::SOURCE, $year, $holidays);
    }

    /** @return list<HolidayData> */
    private function keep(array $items, int $year): array
    {
        $kept = [];

        foreach ($items as $item) {
            $holiday = is_array($item) ? $this->parse($item, $year) : null;

            if ($holiday !== null && $this->appliesToState($item)) {
                $kept[] = $holiday;
            }
        }

        return $kept;
    }

    private function parse(array $item, int $year): ?HolidayData
    {
        $date = $item['date'] ?? null;
        $name = is_string($item['name'] ?? null) ? trim($item['name']) : '';

        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $name === '') {
            return null;
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $date);
        } catch (Throwable) {
            return null;
        }

        if (! $parsed instanceof CarbonImmutable || $parsed->format('Y-m-d') !== $date || $parsed->year !== $year) {
            return null;
        }

        return new HolidayData($date, mb_substr($name, 0, 255), ($item['is_subject_to_change'] ?? false) === true);
    }

    private function appliesToState(array $item): bool
    {
        $codes = array_filter((array) ($item['state_codes'] ?? []), 'is_string');
        $scope = strtolower((string) ($item['scope'] ?? ''));

        return in_array($this->state(), $codes, true)
            || array_diff(self::ALL_CODES, $codes) === []
            || in_array($scope, ['national', 'nationwide'], true);
    }

    private function state(): string
    {
        return strtoupper((string) config('services.holidays.state_code'));
    }

    private function failed(int $year, string $reason, ?int $status): HolidayFetchResult
    {
        Log::warning('Holidays API call failed', ['year' => $year, 'status' => $status]);

        return HolidayFetchResult::failure(self::SOURCE, $year, ucfirst($reason));
    }
}
