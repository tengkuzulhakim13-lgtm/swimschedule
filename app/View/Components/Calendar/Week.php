<?php

namespace App\View\Components\Calendar;

use App\Calendar\HolidayList;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Week grid (Figma I3 My Schedule): days across (Monday first), time rows down.
 * <x-calendar.week start="2026-10-26" :times="['16:00', '17:00']" :holidays="$holidays"
 *     :events="[['date' => '2026-10-28', 'time' => '16:00', 'title' => 'Beginner', 'subtitle' => 'Pool A']]" />
 */
class Week extends Component
{
    /** @var list<array{date: CarbonImmutable, holiday: ?string}> */
    public array $days = [];

    /** @var array<string, array{title: string, subtitle: ?string, cancelled: bool}> "Y-m-d H:i" => event (optional 'cancelled' => true greys it out) */
    public array $events = [];

    public function __construct(
        DateTimeInterface|string $start,
        public array $times = [],
        array $events = [],
        iterable $holidays = [],
        public ?string $prevHref = null,
        public ?string $nextHref = null,
    ) {
        $monday = CarbonImmutable::parse($start)->startOfWeek(CarbonImmutable::MONDAY);
        $holidayList = new HolidayList($holidays);

        foreach (range(0, 6) as $offset) {
            $day = $monday->addDays($offset);
            $this->days[] = ['date' => $day, 'holiday' => $holidayList->nameFor($day)];
        }

        foreach ($events as $event) {
            $this->events[HolidayList::key($event['date']).' '.$event['time']] = [
                'title' => $event['title'],
                'subtitle' => $event['subtitle'] ?? null,
                'cancelled' => (bool) ($event['cancelled'] ?? false),
            ];
        }
    }

    public function title(): string
    {
        [$first, $last] = [$this->days[0]['date'], $this->days[6]['date']];

        return $first->format($first->month === $last->month ? 'j' : 'j M').' - '.$last->format('j M Y');
    }

    public function eventAt(CarbonImmutable $day, string $time): ?array
    {
        return $this->events[$day->toDateString().' '.$time] ?? null;
    }

    public function timeLabel(string $time): string
    {
        $parsed = CarbonImmutable::parse($time);

        return $parsed->format($parsed->minute === 0 ? 'g A' : 'g:i A');
    }

    public function render(): View
    {
        return view('components.calendar.week');
    }
}
