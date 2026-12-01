<?php

namespace Tests\Feature\Holidays;

use App\Models\Instructor;
use App\Models\Member;
use App\Models\PublicHoliday;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\HolidayApiFixture;
use Tests\TestCase;

/** J7: holidays:sync and the admin Sync button save the club's holidays without duplicates; pages never call the API. */
class HolidaySyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 10:00:00');
        config(['services.holidays.base_url' => 'https://holidays.test', 'services.holidays.state_code' => 'SGR']);
    }

    public function test_syncing_twice_creates_no_duplicates(): void
    {
        $this->fakeApi();

        $this->artisan('holidays:sync')
            ->expectsOutput('Source: Malaysia Holiday API (SGR). 2026 and 2027: 10 added, 0 updated, 0 unchanged, 0 removed.')
            ->assertSuccessful();
        $this->artisan('holidays:sync')
            ->expectsOutput('Source: Malaysia Holiday API (SGR). 2026 and 2027: 0 added, 0 updated, 10 unchanged, 0 removed.')
            ->assertSuccessful();

        $this->assertSame(10, PublicHoliday::count());
        $this->assertSame(5, PublicHoliday::whereYear('holiday_date', 2026)->count());
        $holiday = PublicHoliday::whereDate('holiday_date', '2026-03-21')->sole();
        $this->assertSame('Hari Raya Puasa', $holiday->name);
        $this->assertTrue($holiday->is_subject_to_change);
    }

    public function test_a_negeri_sembilan_only_holiday_is_never_stored(): void
    {
        $this->fakeApi();

        $this->artisan('holidays:sync')->assertSuccessful();

        $this->assertSame(0, PublicHoliday::where('name', 'like', '%Negeri Sembilan%')->count());
    }

    public function test_changed_names_are_updated_and_dropped_dates_removed_for_the_synced_year_only(): void
    {
        PublicHoliday::create(['holiday_date' => '2026-03-21', 'name' => 'Hari Raya Aidilfitri', 'is_subject_to_change' => false]);
        PublicHoliday::create(['holiday_date' => '2026-03-21', 'name' => 'Duplicate row', 'is_subject_to_change' => false]);
        PublicHoliday::create(['holiday_date' => '2026-07-07', 'name' => 'No longer listed', 'is_subject_to_change' => false]);
        PublicHoliday::create(['holiday_date' => '2025-07-07', 'name' => 'Another year', 'is_subject_to_change' => false]);
        $this->fakeApi();

        $this->artisan('holidays:sync', ['--year' => '2026'])
            ->expectsOutput('Source: Malaysia Holiday API (SGR). 2026: 4 added, 1 updated, 0 unchanged, 1 removed.')
            ->assertSuccessful();

        $this->assertSame(['Hari Raya Puasa'], PublicHoliday::whereDate('holiday_date', '2026-03-21')->pluck('name')->all());
        $this->assertFalse(PublicHoliday::whereDate('holiday_date', '2026-07-07')->exists());
        $this->assertTrue(PublicHoliday::whereDate('holiday_date', '2025-07-07')->exists(), 'other years are untouched');
    }

    public function test_two_holidays_on_one_date_are_stored_as_one_row(): void
    {
        Http::fake(['holidays.test/*' => Http::response(HolidayApiFixture::year(2026, [
            ['name' => 'Hari Wesak', 'date' => '2026-08-31', 'state_codes' => ['SGR'], 'is_subject_to_change' => true],
        ]))]);

        $this->artisan('holidays:sync', ['--year' => '2026'])->assertSuccessful();

        $row = PublicHoliday::whereDate('holiday_date', '2026-08-31')->sole();
        $this->assertSame('Hari Kebangsaan / Hari Wesak', $row->name);
        $this->assertTrue($row->is_subject_to_change);
    }

    public function test_a_failed_sync_keeps_the_old_rows_and_exits_with_a_failure(): void
    {
        PublicHoliday::create(['holiday_date' => '2026-12-11', 'name' => 'Hari Keputeraan Sultan Selangor', 'is_subject_to_change' => false]);
        Http::fake(['holidays.test/*' => Http::sequence()
            ->push(HolidayApiFixture::year(2026))
            ->push('Server error', 500)]);

        $this->artisan('holidays:sync')
            ->expectsOutput('Sync failed: The holidays API answered with an error (HTTP 500). The existing holidays were kept.')
            ->assertFailed();

        $this->assertSame(['Hari Keputeraan Sultan Selangor'], PublicHoliday::pluck('name')->all(), 'nothing changed, not even the year that worked');
    }

    public function test_the_year_option_is_validated(): void
    {
        Http::fake();

        $this->artisan('holidays:sync', ['--year' => '26'])->assertExitCode(2);

        Http::assertNothingSent();
    }

    public function test_the_admin_sync_button_shows_the_counts(): void
    {
        $this->fakeApi();

        $this->actingAs($this->admin())->post(route('admin.holidays.sync'))
            ->assertRedirect(route('admin.holidays.index'))
            ->assertSessionHas('status', 'Synced 2026 and 2027 from the Malaysia Holiday API: 10 added, 0 updated, 0 unchanged, 0 removed.');

        $this->assertSame(10, PublicHoliday::count());
        $this->get(route('admin.holidays.index'))->assertSee('Sync from the holidays API')->assertSee(route('admin.holidays.sync'), false);
    }

    public function test_a_failed_button_sync_shows_an_error_and_keeps_the_rows(): void
    {
        PublicHoliday::create(['holiday_date' => '2026-12-25', 'name' => 'Hari Krismas', 'is_subject_to_change' => false]);
        Http::fake(['holidays.test/*' => Http::response('', 503)]);

        $this->actingAs($this->admin())->followingRedirects()->post(route('admin.holidays.sync'))
            ->assertOk()
            ->assertSee('Sync failed: The holidays API answered with an error (HTTP 503). The existing holidays were kept.');

        $this->assertSame(1, PublicHoliday::count());
    }

    public function test_instructors_and_members_cannot_sync(): void
    {
        Http::fake();

        foreach ([User::factory()->instructor()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)->post(route('admin.holidays.sync'))->assertForbidden();
        }

        Http::assertNothingSent();
    }

    public function test_the_sync_button_is_rate_limited(): void
    {
        $this->fakeApi();
        $admin = $this->admin();

        foreach (range(1, 3) as $ignored) {
            $this->actingAs($admin)->post(route('admin.holidays.sync'))->assertSessionHas('status');
        }

        $this->actingAs($admin)->post(route('admin.holidays.sync'))
            ->assertRedirect(route('admin.holidays.index'))
            ->assertSessionHas('error', 'Too many syncs. Try again in 10 minutes; the stored holidays are unchanged.');
        Http::assertSentCount(6); // 3 syncs of 2 years each, none for the refused one
    }

    public function test_pages_never_call_the_holidays_api(): void
    {
        Http::fake();
        PublicHoliday::create(['holiday_date' => '2026-12-11', 'name' => 'Hari Keputeraan Sultan Selangor', 'is_subject_to_change' => false]);
        $instructor = Instructor::factory()->create();
        $member = Member::factory()->create();

        $this->actingAs($this->admin())->get(route('admin.holidays.index'))->assertOk()->assertSee('Hari Keputeraan Sultan Selangor');
        $this->get(route('admin.sessions.index'))->assertOk();
        $this->actingAs($instructor->user)->get(route('instructor.availability.index'))->assertOk();
        $this->get(route('instructor.schedule'))->assertOk();
        $this->actingAs($member->user)->get(route('member.dashboard'))->assertOk();
        $this->get(route('member.book.sessions'));

        Http::assertNothingSent();
    }

    public function test_the_sync_is_scheduled_yearly_and_monthly(): void
    {
        $expressions = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command ?? '', 'holidays:sync'))
            ->map(fn ($event) => $event->expression)->sort()->values()->all();

        $this->assertSame(['0 2 1 1 *', '0 3 1 * *'], $expressions);
    }

    private function fakeApi(): void
    {
        Http::fake(fn ($request) => Http::response(HolidayApiFixture::year((int) $request['year'])));
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }
}
