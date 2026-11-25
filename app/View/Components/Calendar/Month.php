<?php

namespace App\View\Components\Calendar;

use App\Calendar\HolidayList;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Month calendar (Figma 03 Set Availability), weeks start on Sunday.
 * <x-calendar.month month="2026-10" :slots="['2026-10-07' => ['4 - 5 PM']]"
 *     :holidays="$holidays" selected="2026-10-28" prev-href="..." next-href="..." />
 */
class Month extends Component
{
    public CarbonImmutable $first;

    /** @var list<list<array{date: CarbonImmutable, slots: list<string>, holiday: ?string, selected: bool}|null>> */
    public array $weeks = [];

    public function __construct(
        DateTimeInterface|string $month,
        array $slots = [],
        iterable $holidays = [],
        DateTimeInterface|string|null $selected = null,
        public ?string $prevHref = null,
        public ?string $nextHref = null,
    ) {
        $this->first = CarbonImmutable::parse($month)->startOfMonth();
        $holidayList = new HolidayList($holidays);
        $selectedKey = $selected ? HolidayList::key($selected) : null;

        $days = array_fill(0, $this->first->dayOfWeek, null); // blanks before the 1st (Sunday = 0)
        for ($day = $this->first; $day->month === $this->first->month; $day = $day->addDay()) {
            $key = $day->toDateString();
            $days[] = [
                'date' => $day,
                'slots' => array_values($slots[$key] ?? []),
                'holiday' => $holidayList->nameFor($day),
                'selected' => $key === $selectedKey,
            ];
        }

        $this->weeks = array_chunk(array_pad($days, (int) ceil(count($days) / 7) * 7, null), 7);
    }

    public function render(): View
    {
        return view('components.calendar.month');
    }
}
