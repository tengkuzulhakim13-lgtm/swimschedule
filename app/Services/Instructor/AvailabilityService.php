<?php

namespace App\Services\Instructor;

use App\Models\Availability;
use App\Models\Instructor;
use App\Services\HolidayLookup;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Availability slots (G2, G3), always one instructor's own: the month calendar's slot labels
 * and holidays (read from public_holidays, never the API), the slots of one day, and saving,
 * editing and deleting a slot. Uses the existing columns only (date, start, end, quota).
 */
class AvailabilityService
{
    public function __construct(private readonly HolidayLookup $holidays) {}

    /** @return array<string, list<string>> Y-m-d => slot labels ("4 - 5 PM") for the month */
    public function monthSlots(Instructor $instructor, Carbon $month): array
    {
        return $this->inMonth($instructor, $month)
            ->groupBy(fn (Availability $slot) => $slot->available_date->toDateString())
            ->map(fn ($slots) => $slots->map(fn (Availability $slot) => self::label($slot))->all())
            ->all();
    }

    /** @return array<string, string> Y-m-d => holiday name for the month */
    public function monthHolidays(Carbon $month): array
    {
        return $this->holidays->between($month, $month->copy()->endOfMonth());
    }

    public function holidayOn(Carbon $day): ?string
    {
        return $this->holidays->nameOn($day);
    }

    public function slotsOn(Instructor $instructor, Carbon $day): Collection
    {
        return $instructor->availabilities()->whereDate('available_date', $day)->orderBy('start_time')->get();
    }

    /** @param  array{available_date: string, start_time: string, end_time: string, quota: int}  $data */
    public function add(Instructor $instructor, array $data): Availability
    {
        return $instructor->availabilities()->create($this->normalise($data));
    }

    /** @param  array{available_date: string, start_time: string, end_time: string, quota: int}  $data */
    public function update(Availability $slot, array $data): void
    {
        $slot->update($this->normalise($data));
    }

    public function delete(Availability $slot): void
    {
        $slot->delete();
    }

    /** "4 - 5 PM", "9:30 - 10:30 AM" or "11 AM - 12 PM". */
    public static function label(Availability $slot): string
    {
        $start = Carbon::parse($slot->start_time);
        $end = Carbon::parse($slot->end_time);
        $format = fn (Carbon $time) => $time->format($time->minute === 0 ? 'g' : 'g:i');

        return $start->format('A') === $end->format('A')
            ? $format($start).' - '.$format($end).' '.$end->format('A')
            : $format($start).' '.$start->format('A').' - '.$format($end).' '.$end->format('A');
    }

    private function inMonth(Instructor $instructor, Carbon $month): Collection
    {
        return $instructor->availabilities()
            ->whereDate('available_date', '>=', $month)
            ->whereDate('available_date', '<=', $month->copy()->endOfMonth())
            ->orderBy('available_date')
            ->orderBy('start_time')
            ->get();
    }

    private function normalise(array $data): array
    {
        return [...$data, 'start_time' => $data['start_time'].':00', 'end_time' => $data['end_time'].':00'];
    }
}
