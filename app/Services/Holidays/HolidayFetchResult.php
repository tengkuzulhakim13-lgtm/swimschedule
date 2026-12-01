<?php

namespace App\Services\Holidays;

/** The outcome of fetching one year from the holidays API: the club's holidays, or a clear failure. */
final readonly class HolidayFetchResult
{
    /** @param  list<HolidayData>  $holidays */
    private function __construct(
        public bool $ok,
        public string $source,
        public int $year,
        public array $holidays,
        public ?string $error,
    ) {}

    /** @param  list<HolidayData>  $holidays */
    public static function success(string $source, int $year, array $holidays): self
    {
        return new self(true, $source, $year, $holidays, null);
    }

    public static function failure(string $source, int $year, string $error): self
    {
        return new self(false, $source, $year, [], $error);
    }
}
