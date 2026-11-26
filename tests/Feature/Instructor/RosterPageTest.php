<?php

namespace Tests\Feature\Instructor;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Instructor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** G5: the roster of an own session, with "Class N of M" and the Final test tag on the enrolment's last class. */
class RosterPageTest extends TestCase
{
    use RefreshDatabase;

    private Instructor $me;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 09:00:00');
        $this->me = User::factory()->instructor()->create()->instructor()->create(['full_name' => 'Aisha Rahman', 'status' => 'active']);
    }

    public function test_an_instructor_cannot_open_the_roster_of_another_instructors_session(): void
    {
        $theirs = ClassSession::factory()->create(['session_date' => '2026-12-03']);

        $this->actingAs($this->me->user)->get(route('instructor.roster', ['session' => $theirs->id]))->assertForbidden();
        $this->actingAs($this->me->user)->get(route('instructor.roster', ['session' => 99999]))->assertNotFound();
    }

    public function test_the_roster_shows_the_booked_swimmers_but_not_cancelled_bookings(): void
    {
        $session = $this->classOn('2026-12-03');
        $booked = $this->bookOn($session, Enrolment::factory()->create());
        $cancelled = $this->bookOn($session, Enrolment::factory()->create());
        $cancelled->forceFill(['status' => BookingStatus::Cancelled])->save();

        $html = $this->roster($session)->assertOk()->getContent();

        $this->assertStringContainsString('data-booking="'.$booked->id.'"', $html);
        $this->assertStringNotContainsString('data-booking="'.$cancelled->id.'"', $html);
        $this->assertStringContainsString('Swimmers (1 / '.$session->capacity.')', $html);
        $this->assertStringContainsString(e($booked->swimmer->full_name), $html);
    }

    public function test_class_numbers_follow_the_date_order_and_the_final_test_tag_is_only_on_the_last_class(): void
    {
        $enrolment = Enrolment::factory()->create();
        $enrolment->package->update(['total_classes' => 10]);
        $third = $this->bookOn($this->classOn('2026-12-10'), $enrolment);
        $first = $this->bookOn($this->classOn('2026-12-03'), $enrolment);
        $cancelled = $this->bookOn($this->classOn('2026-12-05'), $enrolment);
        $cancelled->forceFill(['status' => BookingStatus::Cancelled])->save();
        $second = $this->bookOn($this->classOn('2026-12-08'), $enrolment);

        $this->assertRow($first, 'Class 1 of 10', final: false);
        $this->assertRow($second, 'Class 2 of 10', final: false);
        $this->assertRow($third, 'Class 3 of 10', final: true);
    }

    public function test_without_a_choice_the_next_own_class_is_shown_and_chips_list_own_classes(): void
    {
        $later = $this->classOn('2026-12-05');
        $next = $this->classOn('2026-12-02');
        $theirs = ClassSession::factory()->create(['session_date' => '2026-12-02']);

        $html = $this->actingAs($this->me->user)->get(route('instructor.roster'))->assertOk()->getContent();

        $this->assertStringContainsString('data-roster="'.$next->id.'"', $html);
        $this->assertStringContainsString(route('instructor.roster', ['session' => $later->id]), $html);
        $this->assertStringNotContainsString(route('instructor.roster', ['session' => $theirs->id]), $html);
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('instructor/roster'), '#').'"\s+aria-current="page"#', $html);
    }

    private function assertRow(Booking $booking, string $number, bool $final): void
    {
        preg_match('#data-booking="'.$booking->id.'".*?</tr>#s', $this->roster($booking->classSession)->getContent(), $row);

        $this->assertStringContainsString($number, $row[0]);
        $final ? $this->assertStringContainsString('data-final-test', $row[0]) : $this->assertStringNotContainsString('data-final-test', $row[0]);
    }

    private function roster(ClassSession $session)
    {
        return $this->actingAs($this->me->user)->get(route('instructor.roster', ['session' => $session->id]));
    }

    private function classOn(string $date): ClassSession
    {
        return ClassSession::factory()->for($this->me)->create(['session_date' => $date, 'start_time' => '16:00:00', 'end_time' => '17:00:00', 'capacity' => 6]);
    }

    private function bookOn(ClassSession $session, Enrolment $enrolment): Booking
    {
        return Booking::factory()->create(['class_session_id' => $session->id, 'enrolment_id' => $enrolment->id, 'swimmer_id' => $enrolment->swimmer_id]);
    }
}
