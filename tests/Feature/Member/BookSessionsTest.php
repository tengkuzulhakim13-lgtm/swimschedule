<?php

namespace Tests\Feature\Member;

use App\Enums\ClassSessionStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\Member;
use App\Models\Package;
use App\Models\Pool;
use App\Models\PublicHoliday;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** H4: booking step 2, choose sessions. The choice is kept in the session only; the server enforces every limit. */
class BookSessionsTest extends TestCase
{
    use RefreshDatabase;

    private Member $me;

    private Swimmer $aina;

    private Package $package;

    private Pool $poolA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-09 12:00:00'); // Wednesday noon
        $this->me = Member::factory()->create();
        $this->aina = Swimmer::factory()->for($this->me)->create(['full_name' => 'Nur Aina']);
        $this->package = Package::factory()->for(SkillLevel::factory()->state(['name' => 'Beginner']))->create(['name' => 'Learn to Swim', 'total_classes' => 3]);
        $this->poolA = Pool::factory()->create(['name' => 'Pool A']);
    }

    public function test_only_scheduled_future_sessions_with_an_active_instructor_at_the_package_level_are_listed(): void
    {
        $listed = [$this->classOn(1), $this->classOn(0, '16:00:00')]; // tomorrow; later today
        $hidden = [
            $this->classOn(-1),                                        // yesterday
            $this->classOn(0, '10:00:00'),                             // earlier today
            $this->classOn(2, status: ClassSessionStatus::Cancelled),
            $this->classOn(2, status: ClassSessionStatus::Completed),
            $this->classOn(3, instructor: Instructor::factory()->create(['status' => 'inactive'])),
            $this->classOn(3, level: SkillLevel::factory()->create()), // another difficulty
        ];

        $html = $this->chooseStep1()->get(route('member.book.sessions'))->assertOk()->getContent();

        foreach ($listed as $session) {
            $this->assertStringContainsString('data-session="'.$session->id.'"', $html);
        }
        foreach ($hidden as $session) {
            $this->assertStringNotContainsString('data-session="'.$session->id.'"', $html);
            $this->post(route('member.book.sessions.select'), ['session_id' => $session->id])
                ->assertSessionHas('error', 'This class is not available to book.');
        }
        $this->assertStringContainsString($listed[0]->instructor->full_name, $html);
        $this->assertStringNotContainsString('data-no-instructor', $html);
        $this->assertSame([], session('booking.session_ids'));
    }

    public function test_the_no_instructor_banner_shows_when_the_table_is_empty(): void
    {
        $this->classOn(1);

        $this->chooseStep1()->get(route('member.book.sessions', ['date' => '2026-12-20']))
            ->assertOk()->assertSee('data-no-instructor', false)->assertSee('No instructor is available for these filters.');
    }

    public function test_the_page_needs_step_1_and_an_own_swimmer(): void
    {
        $this->actingAs($this->me->user)->get(route('member.book.sessions'))
            ->assertRedirect(route('member.book.package'))->assertSessionHas('error', 'Choose a swimmer and a package first.');

        $theirs = Swimmer::factory()->create();
        $this->withSession(['booking' => ['swimmer_id' => $theirs->id, 'package_id' => $this->package->id, 'session_ids' => []]])
            ->get(route('member.book.sessions'))->assertRedirect(route('member.book.package'));
        $this->assertNull(session('booking'));

        $this->withSession(['booking' => ['swimmer_id' => $theirs->id, 'package_id' => $this->package->id, 'session_ids' => []]])
            ->post(route('member.book.sessions.select'), ['session_id' => $this->classOn(1)->id])->assertRedirect(route('member.book.package'));
        $this->assertNull(session('booking'));
    }

    public function test_select_and_remove_keep_the_choice_in_the_session_and_save_nothing(): void
    {
        $session = $this->classOn(1);

        $this->chooseStep1()->post(route('member.book.sessions.select'), ['session_id' => $session->id])
            ->assertSessionHas('status', 'Thu 10 Dec, 4:00 PM chosen.');
        $this->assertSame([$session->id], session('booking.session_ids'));
        $this->assertSame(0, Booking::count());

        $html = $this->get(route('member.book.sessions'))->getContent();
        $this->assertStringContainsString('1 of 3 chosen', $html);
        $this->assertMatchesRegularExpression('#data-session="'.$session->id.'"\s+data-chosen.*?data-remove#s', $html);

        $this->post(route('member.book.sessions.remove'), ['session_id' => $session->id]);
        $this->assertSame([], session('booking.session_ids'));
    }

    public function test_the_number_chosen_cannot_exceed_the_package_classes(): void
    {
        $sessions = collect(range(1, 4))->map(fn ($day) => $this->classOn($day));
        $this->chooseStep1();

        foreach ($sessions->take(3) as $session) {
            $this->post(route('member.book.sessions.select'), ['session_id' => $session->id])->assertSessionMissing('error');
        }
        $this->post(route('member.book.sessions.select'), ['session_id' => $sessions[3]->id])
            ->assertSessionHas('error', 'You can choose up to 3 classes for Learn to Swim. Remove one to choose another.');

        $this->assertSame($sessions->take(3)->pluck('id')->all(), session('booking.session_ids'));
        $html = $this->get(route('member.book.sessions'))->getContent();
        $this->assertMatchesRegularExpression('#data-session="'.$sessions[2]->id.'".*?data-final-test#s', $html, 'The last chosen class by date is the final test.');
        $this->assertSame(1, substr_count($html, 'data-final-test'));
    }

    public function test_a_full_class_shows_join_waitlist_and_cannot_be_chosen(): void
    {
        $full = $this->classOn(1, capacity: 1);
        Booking::factory()->create(['class_session_id' => $full->id]);

        $html = $this->chooseStep1()->get(route('member.book.sessions'))->getContent();
        $this->assertMatchesRegularExpression('#data-session="'.$full->id.'".*?Full.*?action="'.preg_quote(route('member.waitlist.store'), '#').'".*?data-waitlist#s', $html);

        $this->post(route('member.book.sessions.select'), ['session_id' => $full->id])
            ->assertSessionHas('error', 'This class is full. Join the waitlist instead.');
        $this->assertSame([], session('booking.session_ids'));
    }

    public function test_a_class_the_swimmer_is_already_booked_on_cannot_be_chosen(): void
    {
        $session = $this->classOn(1);
        Booking::factory()->create(['swimmer_id' => $this->aina->id, 'class_session_id' => $session->id]);

        $this->chooseStep1()->get(route('member.book.sessions'))->assertSee('Already booked');
        $this->post(route('member.book.sessions.select'), ['session_id' => $session->id])
            ->assertSessionHas('error', 'Nur Aina is already booked on this class.');
    }

    public function test_two_overlapping_classes_cannot_both_be_chosen(): void
    {
        $first = $this->classOn(1, '16:00:00');
        $overlapping = $this->classOn(1, '16:30:00', end: '17:30:00', pool: Pool::factory()->create());
        $after = $this->classOn(1, '17:00:00', end: '18:00:00', pool: Pool::factory()->create());

        $this->chooseStep1()->post(route('member.book.sessions.select'), ['session_id' => $first->id]);
        $this->post(route('member.book.sessions.select'), ['session_id' => $overlapping->id])
            ->assertSessionHas('error', 'This class overlaps Thu 10 Dec, 4:00 PM, which you already chose for Nur Aina.');
        $this->post(route('member.book.sessions.select'), ['session_id' => $after->id])->assertSessionMissing('error');

        $this->assertSame([$first->id, $after->id], session('booking.session_ids'));
    }

    public function test_a_class_on_a_public_holiday_shows_the_holiday_name_from_the_table(): void
    {
        Http::fake();
        $session = $this->classOn(16); // Fri 25 Dec
        PublicHoliday::factory()->create(['holiday_date' => '2026-12-25', 'name' => 'Hari Krismas']);

        $this->chooseStep1()->get(route('member.book.sessions'))
            ->assertSee('Public holiday: Hari Krismas');
        Http::assertNothingSent();
    }

    public function test_the_pool_date_and_time_filters(): void
    {
        $poolB = Pool::factory()->create(['name' => 'Pool B']);
        $a = $this->classOn(1, '16:00:00');
        $b = $this->classOn(2, '17:00:00', end: '18:00:00', pool: $poolB);
        $this->chooseStep1();

        $this->assertListed(['pool' => $poolB->id], $b, $a);
        $this->assertListed(['date' => '2026-12-10'], $a, $b);
        $this->assertListed(['time' => '17:00'], $b, $a);
        $this->get(route('member.book.sessions', ['time' => 'soon']))->assertSessionHasErrors('time');
    }

    public function test_changing_the_swimmer_empties_the_chosen_classes(): void
    {
        $adam = Swimmer::factory()->for($this->me)->create();
        $session = $this->classOn(1);
        $this->chooseStep1()->post(route('member.book.sessions.select'), ['session_id' => $session->id]);

        $this->post(route('member.book.package.store'), ['swimmer_id' => $this->aina->id, 'package_id' => $this->package->id])
            ->assertRedirect(route('member.book.sessions'));
        $this->assertSame([$session->id], session('booking.session_ids'), 'The same swimmer and package keep the choice.');

        $this->post(route('member.book.package.store'), ['swimmer_id' => $adam->id, 'package_id' => $this->package->id]);
        $this->assertSame(['swimmer_id' => $adam->id, 'package_id' => $this->package->id, 'session_ids' => []], session('booking'));
    }

    private function assertListed(array $filters, ClassSession $shown, ClassSession $hidden): void
    {
        $this->get(route('member.book.sessions', $filters))
            ->assertSee('data-session="'.$shown->id.'"', false)
            ->assertDontSee('data-session="'.$hidden->id.'"', false);
    }

    private function chooseStep1(): static
    {
        return $this->actingAs($this->me->user)->withSession(['booking' => ['swimmer_id' => $this->aina->id, 'package_id' => $this->package->id, 'session_ids' => []]]);
    }

    private function classOn(int $days, string $start = '16:00:00', ?string $end = null, ?ClassSessionStatus $status = null, ?Instructor $instructor = null, ?SkillLevel $level = null, ?Pool $pool = null, int $capacity = 6): ClassSession
    {
        $session = ClassSession::factory()->create([
            'instructor_id' => ($instructor ?? Instructor::factory()->create())->id,
            'pool_id' => ($pool ?? $this->poolA)->id,
            'skill_level_id' => ($level ?? $this->package->skillLevel)->id,
            'session_date' => today()->addDays($days)->toDateString(),
            'start_time' => $start,
            'end_time' => $end ?? sprintf('%02d:00:00', (int) substr($start, 0, 2) + 1),
            'capacity' => $capacity,
        ]);
        $session->forceFill(['status' => $status ?? ClassSessionStatus::Scheduled])->save();

        return $session;
    }
}
