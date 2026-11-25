<?php

namespace App\Calendar;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Public holidays by date, for marking calendar days. Accepts either
 * ['2026-08-31' => 'Merdeka Day'] or a list of items (arrays or models)
 * with "date" and "name", such as rows from the public_holidays table.
 */
class HolidayList
{
    /** @var array<string, string> Y-m-d => name */
    private array $names = [];

    public function __construct(iterable $holidays = [])
    {
        foreach ($holidays as $key => $holiday) {
            if (is_string($holiday)) {
                $this->add($key, $holiday);
            } else {
                $this->add(data_get($holiday, 'date'), (string) data_get($holiday, 'name'));
            }
        }
    }

    public function nameFor(DateTimeInterface|string $date): ?string
    {
        return $this->names[self::key($date)] ?? null;
    }

    public static function key(DateTimeInterface|string $date): string
    {
        return CarbonImmutable::parse($date)->toDateString();
    }

    private function add(DateTimeInterface|string $date, string $name): void
    {
        $key = self::key($date);
        $this->names[$key] = isset($this->names[$key]) ? $this->names[$key].' / '.$name : $name;
    }
}
