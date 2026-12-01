<?php

namespace App\Services;

use App\Models\PublicHoliday;
use App\Services\Holidays\HolidayData;
use App\Services\Holidays\HolidaySyncResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Saves the club's public holidays into public_holidays (J7), used by holidays:sync, the scheduler
 * and the admin Sync button. Every year is fetched first; if any fetch fails nothing is changed and
 * the stored rows are kept. Otherwise, in one transaction, each year is upserted on the date (one
 * row per date; two holidays on one date are stored as "A / B"), and stored dates of that year the
 * API no longer lists are removed.
 */
class HolidaySyncService
{
    public function __construct(private readonly HolidayService $api) {}

    /** @param  list<int>  $years */
    public function sync(array $years): HolidaySyncResult
    {
        $fetched = [];
        foreach ($years as $year) {
            $result = $this->api->fetchYear($year);
            if (! $result->ok) {
                return new HolidaySyncResult(false, $result->source, $years, error: $result->error);
            }
            $fetched[$year] = $result->holidays;
        }

        $counts = DB::transaction(function () use ($fetched) {
            $counts = ['added' => 0, 'updated' => 0, 'unchanged' => 0, 'removed' => 0];
            foreach ($fetched as $year => $holidays) {
                foreach ($this->saveYear($year, $holidays) as $key => $n) {
                    $counts[$key] += $n;
                }
            }

            return $counts;
        });

        return new HolidaySyncResult(true, HolidayService::SOURCE, $years, ...$counts);
    }

    /**
     * @param  list<HolidayData>  $holidays
     * @return array{added: int, updated: int, unchanged: int, removed: int}
     */
    private function saveYear(int $year, array $holidays): array
    {
        $counts = ['added' => 0, 'updated' => 0, 'unchanged' => 0, 'removed' => 0];
        $stored = PublicHoliday::whereYear('holiday_date', $year)->lockForUpdate()->orderBy('id')->get()->toBase()
            ->groupBy(fn (PublicHoliday $row) => $row->holiday_date->format('Y-m-d'));
        $wanted = $this->onePerDate($holidays);

        foreach ($wanted as $date => [$name, $changes]) {
            $counts[$this->saveDate($date, $name, $changes, $stored->get($date, collect()))]++;
        }

        foreach ($stored->except($wanted->keys()->all()) as $rows) {
            $counts['removed'] += $rows->count();
            PublicHoliday::whereKey($rows->pluck('id')->all())->delete();
        }

        return $counts;
    }

    /** @return 'added'|'updated'|'unchanged' */
    private function saveDate(string $date, string $name, bool $changes, Collection $rows): string
    {
        if ($rows->isEmpty()) {
            PublicHoliday::create(['holiday_date' => $date, 'name' => $name, 'is_subject_to_change' => $changes]);

            return 'added';
        }

        $row = $rows->first();
        $extra = $rows->slice(1);
        if ($extra->isEmpty() && $row->name === $name && $row->is_subject_to_change === $changes) {
            return 'unchanged';
        }

        PublicHoliday::whereKey($extra->pluck('id')->all())->delete(); // older duplicates for the date are folded into one row
        $row->update(['name' => $name, 'is_subject_to_change' => $changes]);

        return 'updated';
    }

    /**
     * @param  list<HolidayData>  $holidays
     * @return Collection<string, array{string, bool}> date => [name, subject to change]
     */
    private function onePerDate(array $holidays): Collection
    {
        return collect($holidays)->groupBy('date')->map(fn (Collection $day) => [
            mb_substr($day->pluck('name')->unique()->implode(' / '), 0, 255),
            $day->contains(fn (HolidayData $h) => $h->subjectToChange),
        ]);
    }
}
