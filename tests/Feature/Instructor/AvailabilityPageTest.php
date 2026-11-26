<?php

namespace Tests\Feature\Instructor;

use App\Models\Instructor;
use App\Models\PublicHoliday;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** G2: the set availability page shows the instructor's own slots and the stored public holidays on the month calendar. */
class AvailabilityPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 09:00:00');
    }

    public function test_a_seeded_holiday_date_shows_its_name_on_the_calendar(): void
    {
        Http::fake();
        PublicHoliday::create(['holiday_date' => '2026-12-25', 'name' => 'Hari Krismas', 'is_subject_to_change' => false]);
        PublicHoliday::create(['holiday_date' => '2027-01-01', 'name' => 'Tahun Baharu', 'is_subject_to_change' => false]);

        $html = $this->actingAs($this->instructor()->user)->get(route('instructor.availability.index', ['month' => '2026-12']))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#data-date="2026-12-25"\s+data-holiday="Hari Krismas"#', $html);
        $this->assertStringContainsString('Hari Krismas', $html);
        $this->assertStringNotContainsString('Tahun Baharu', $html, 'Only this month\'s holidays.');
        Http::assertNothingSent();
    }

    public function test_the_calendar_shows_only_own_slots(): void
    {
        $me = $this->instructor();
        $other = $this->instructor();
        $me->availabilities()->create(['available_date' => '2026-12-09', 'start_time' => '16:00:00', 'end_time' => '17:00:00', 'quota' => 6]);
        $other->availabilities()->create(['available_date' => '2026-12-10', 'start_time' => '09:30:00', 'end_time' => '10:30:00', 'quota' => 4]);

        $html = $this->actingAs($me->user)->get(route('instructor.availability.index', ['month' => '2026-12']))->getContent();

        $this->assertMatchesRegularExpression('#data-date="2026-12-09".*?4 - 5 PM#s', $html);
        $this->assertStringNotContainsString('9:30 - 10:30 AM', $html);
    }

    public function test_choosing_a_day_shows_that_days_slots_and_the_form(): void
    {
        $me = $this->instructor();
        $me->availabilities()->create(['available_date' => '2026-12-09', 'start_time' => '16:00:00', 'end_time' => '17:00:00', 'quota' => 6]);

        $html = $this->actingAs($me->user)->get(route('instructor.availability.index', ['date' => '2026-12-09']))->getContent();

        $this->assertStringContainsString('Wednesday, 9 December 2026', $html);
        $this->assertMatchesRegularExpression('#data-day-slots.*?4 - 5 PM.*?Quota 6#s', $html);
        $this->assertMatchesRegularExpression('#name="available_date"\s+type="date"\s+value="2026-12-09"#', $html);
        $this->assertMatchesRegularExpression('#aria-current="date"#', $html);
    }

    public function test_the_form_saves_a_slot_for_the_signed_in_instructor(): void
    {
        $me = $this->instructor();

        $this->actingAs($me->user)->post(route('instructor.availability.store'), ['available_date' => '2026-12-09', 'start_time' => '16:00', 'end_time' => '17:00', 'quota' => 6, 'instructor_id' => 999])
            ->assertRedirect(route('instructor.availability.index', ['date' => '2026-12-09']));

        $slot = $me->availabilities()->sole();
        $this->assertSame('16:00:00', substr($slot->start_time, 0, 8));
        $this->assertSame(6, $slot->quota);
    }

    public function test_the_sidebar_item_is_a_link_now(): void
    {
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('instructor/availability'), '#').'"\s+aria-current="page"#', $this->actingAs($this->instructor()->user)->get(route('instructor.availability.index'))->getContent());
    }

    private function instructor(): Instructor
    {
        return User::factory()->instructor()->create()->instructor()->create(['full_name' => 'Aisha Rahman', 'status' => 'active']);
    }
}
