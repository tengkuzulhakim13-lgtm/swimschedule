<?php

namespace App\Services\Holidays;

/** The outcome of a holiday sync: the counts, or why it failed (the stored rows were then kept). */
final readonly class HolidaySyncResult
{
    /** @param  list<int>  $years */
    public function __construct(
        public bool $ok,
        public string $source,
        public array $years,
        public int $added = 0,
        public int $updated = 0,
        public int $unchanged = 0,
        public int $removed = 0,
        public ?string $error = null,
    ) {}

    /** "2026 and 2027" or "2027" */
    public function yearsLabel(): string
    {
        return implode(' and ', $this->years);
    }

    /** "3 added, 1 updated, 30 unchanged, 0 removed" */
    public function counts(): string
    {
        return "{$this->added} added, {$this->updated} updated, {$this->unchanged} unchanged, {$this->removed} removed";
    }
}
