<?php

namespace Tests\Feature\Holidays;

use App\Services\HolidayService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\HolidayApiFixture;
use Tests\TestCase;

/** J6: HolidayService reads one year from the (faked) Malaysia Holiday API and keeps the club's holidays. */
class HolidayServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.holidays.base_url' => 'https://holidays.test', 'services.holidays.state_code' => 'SGR']);
    }

    public function test_a_year_is_parsed_with_date_malay_name_and_subject_to_change(): void
    {
        Http::fake(['holidays.test/*' => Http::response(HolidayApiFixture::year(2026))]);

        $result = app(HolidayService::class)->fetchYear(2026);

        $this->assertTrue($result->ok);
        $this->assertSame('Malaysia Holiday API', $result->source);
        $this->assertNull($result->error);
        $byDate = collect($result->holidays)->keyBy('date');
        $this->assertSame('Hari Keputeraan Sultan Selangor', $byDate['2026-12-11']->name);
        $this->assertFalse($byDate['2026-12-11']->subjectToChange);
        $this->assertSame('Hari Raya Puasa', $byDate['2026-03-21']->name);
        $this->assertTrue($byDate['2026-03-21']->subjectToChange);
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://holidays.test/api/v1/holidays') && $r['year'] == 2026);
    }

    public function test_another_states_holiday_is_dropped_and_a_selangor_one_is_kept(): void
    {
        Http::fake(['holidays.test/*' => Http::response(HolidayApiFixture::year(2026))]);

        $dates = collect(app(HolidayService::class)->fetchYear(2026)->holidays)->pluck('date')->all();

        $this->assertContains('2026-12-11', $dates, 'SGR only');
        $this->assertNotContains('2026-01-14', $dates, 'NSN only (Hari Keputeraan Yang di-Pertuan Besar Negeri Sembilan)');
        $this->assertCount(5, $dates);
    }

    public function test_a_nationwide_holiday_is_kept_even_for_another_state(): void
    {
        config(['services.holidays.state_code' => 'PLS']);
        Http::fake(['holidays.test/*' => Http::response(HolidayApiFixture::year(2026))]);

        $names = collect(app(HolidayService::class)->fetchYear(2026)->holidays)->pluck('name')->all();

        $this->assertSame(['Hari Kebangsaan', 'Hari Malaysia'], $names, 'only the holidays listing all 16 codes (or a national scope)');
    }

    public function test_an_error_response_is_a_clear_failure_not_an_exception(): void
    {
        Http::fake(['holidays.test/*' => Http::response('Server error', 500)]);

        $result = app(HolidayService::class)->fetchYear(2026);

        $this->assertFalse($result->ok);
        $this->assertSame([], $result->holidays);
        $this->assertSame('The holidays API answered with an error (HTTP 500)', $result->error);
    }

    public function test_a_connection_error_is_a_clear_failure(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));

        $result = app(HolidayService::class)->fetchYear(2026);

        $this->assertFalse($result->ok);
        $this->assertSame('The holidays API could not be reached', $result->error);
    }

    public function test_an_unexpected_body_or_a_year_without_selangor_holidays_is_a_failure(): void
    {
        Http::fakeSequence('holidays.test/*')
            ->push(['holidays' => []])
            ->push(['data' => [], 'meta' => ['year' => 2030, 'count' => 0]]);

        $this->assertSame('The holidays API sent an answer in an unexpected format', app(HolidayService::class)->fetchYear(2030)->error);
        $this->assertSame('The holidays API has no holidays for SGR in 2030', app(HolidayService::class)->fetchYear(2030)->error);
    }

    public function test_bad_items_and_dates_outside_the_year_are_skipped(): void
    {
        Http::fake(['holidays.test/*' => Http::response(['data' => [
            ['name' => 'Good', 'date' => '2026-05-01', 'state_codes' => ['SGR'], 'is_subject_to_change' => false],
            ['name' => '', 'date' => '2026-05-02', 'state_codes' => ['SGR']],
            ['name' => 'No date', 'state_codes' => ['SGR']],
            ['name' => 'Bad date', 'date' => '2026-02-30', 'state_codes' => ['SGR']],
            ['name' => 'Next year', 'date' => '2027-01-01', 'state_codes' => ['SGR']],
            'not an object',
        ]])]);

        $result = app(HolidayService::class)->fetchYear(2026);

        $this->assertTrue($result->ok);
        $this->assertSame(['Good'], collect($result->holidays)->pluck('name')->all());
    }
}
