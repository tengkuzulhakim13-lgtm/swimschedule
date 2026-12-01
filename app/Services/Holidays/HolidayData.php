<?php

namespace App\Services\Holidays;

/** One public holiday as read from the holidays API (date as Y-m-d, name as given, usually Malay). */
final readonly class HolidayData
{
    public function __construct(
        public string $date,
        public string $name,
        public bool $subjectToChange,
    ) {}
}
