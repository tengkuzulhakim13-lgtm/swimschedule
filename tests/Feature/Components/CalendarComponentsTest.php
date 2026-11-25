<?php

namespace Tests\Feature\Components;

use App\Calendar\HolidayList;
use Illuminate\View\ViewException;
use Tests\TestCase;

class CalendarComponentsTest extends TestCase
{
    public function test_month_calendar_lays_out_the_month_from_sunday(): void
    {
        $html = (string) $this->blade('<x-calendar.month month="2026-10" />');

        $this->assertStringContainsString('October 2026', $html);
        // 1 October 2026 is a Thursday: four blank cells come first.
        $this->assertMatchesRegularExpression('#<tbody>\s*<tr>(\s*<td aria-hidden="true"></td>){4}\s*<td\s+data-date="2026-10-01"#', $html);
        $this->assertSame(31, substr_count($html, 'data-date="2026-10-'));
        $this->assertStringNotContainsString('data-date="2026-11-01"', $html);
    }

    public function test_month_calendar_shows_slots_and_the_selected_day(): void
    {
        $html = (string) $this->blade(
            '<x-calendar.month month="2026-10" :slots="$slots" selected="2026-10-28" />',
            ['slots' => ['2026-10-07' => ['4 - 5 PM']]],
        );

        $this->assertMatchesRegularExpression('#data-date="2026-10-07".*?4 - 5 PM.*?</td>#s', $html);
        $this->assertMatchesRegularExpression('#data-date="2026-10-28"[^>]*aria-current="date"#s', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="date"'));
    }

    public function test_a_day_passed_as_a_holiday_shows_its_name_on_the_month_calendar(): void
    {
        $html = (string) $this->blade(
            '<x-calendar.month month="2026-08" :holidays="$holidays" />',
            ['holidays' => ['2026-08-31' => 'Merdeka Day']],
        );

        $this->assertMatchesRegularExpression('#data-date="2026-08-31"\s+data-holiday="Merdeka Day".*?Public holiday: </span>Merdeka Day.*?</td>#s', $html);
        $this->assertSame(1, substr_count($html, 'data-holiday='));
    }

    public function test_week_grid_shows_days_times_and_events(): void
    {
        $html = (string) $this->blade(
            '<x-calendar.week start="2026-10-28" :times="[\'16:00\', \'17:30\']" :events="$events" />',
            ['events' => [['date' => '2026-10-28', 'time' => '16:00', 'title' => 'Beginner', 'subtitle' => 'Pool A']]],
        );

        $this->assertStringContainsString('26 Oct - 1 Nov 2026', $html);
        $this->assertMatchesRegularExpression('#Mon 26.*Tue 27.*Wed 28.*Thu 29.*Fri 30.*Sat 31.*Sun 1#s', $html);
        $this->assertStringContainsString('>4 PM</th>', $html);
        $this->assertStringContainsString('>5:30 PM</th>', $html);
        // Row "4 PM": Mon and Tue are empty, Wed holds the event.
        $this->assertMatchesRegularExpression('#4 PM</th>(\s*<td[^>]*border border-border[^>]*>\s*</td>){2}\s*<td[^>]*bg-primary-soft[^>]*>\s*<p[^>]*>Beginner</p>\s*<p[^>]*>Pool A</p>#', $html);
        $this->assertSame(1, substr_count($html, '>Beginner<'));
    }

    public function test_a_day_passed_as_a_holiday_shows_its_name_on_the_week_grid(): void
    {
        $html = (string) $this->blade(
            '<x-calendar.week start="2026-08-31" :times="[\'16:00\']" :holidays="$holidays" />',
            ['holidays' => [['date' => '2026-08-31', 'name' => 'Merdeka Day']]],
        );

        $this->assertStringContainsString('31 Aug - 6 Sep 2026', $html);
        $this->assertMatchesRegularExpression('#data-date="2026-08-31"\s+data-holiday="Merdeka Day".*?Public holiday: </span>Merdeka Day.*?</th>#s', $html);
        $this->assertSame(1, substr_count($html, 'data-holiday='));
    }

    public function test_holiday_list_accepts_maps_and_rows_and_joins_same_day_names(): void
    {
        $list = new HolidayList([
            ['date' => '2026-03-20', 'name' => 'Hari Raya Aidilfitri'],
            (object) ['date' => '2026-03-20', 'name' => 'Second day'],
            '2026-05-01' => 'Labour Day',
        ]);

        $this->assertSame('Hari Raya Aidilfitri / Second day', $list->nameFor('2026-03-20'));
        $this->assertSame('Labour Day', $list->nameFor(now()->setDate(2026, 5, 1)));
        $this->assertNull($list->nameFor('2026-05-02'));
    }

    public function test_navigation_buttons_appear_only_with_links(): void
    {
        $this->assertStringNotContainsString('aria-label="Previous"', (string) $this->blade('<x-calendar.month month="2026-10" />'));
        $this->assertStringContainsString('href="/prev" aria-label="Previous"', (string) $this->blade('<x-calendar.month month="2026-10" prev-href="/prev" next-href="/next" />'));
    }

    public function test_an_invalid_month_is_rejected(): void
    {
        $this->expectException(ViewException::class);

        $this->blade('<x-calendar.month month="not a date" />');
    }
}
