<?php

namespace Tests\Feature\Member;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\TestResult;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** H8: progress and attendance for one of the member's own swimmers at a time. */
class ProgressPageTest extends TestCase
{
    use RefreshDatabase;

    private Member $me;

    private Swimmer $aina;

    private Swimmer $adam;

    private SkillLevel $beginner;

    private SkillLevel $intermediate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-09 12:00:00');
        $this->beginner = SkillLevel::factory()->create(['name' => 'Beginner']);
        $this->intermediate = SkillLevel::factory()->create(['name' => 'Intermediate']);
        $this->me = Member::factory()->create();
        $this->aina = Swimmer::factory()->for($this->me)->create(['full_name' => 'Nur Aina', 'skill_level_id' => $this->beginner->id]);
        $this->adam = Swimmer::factory()->for($this->me)->create(['full_name' => 'Adam Rahman', 'skill_level_id' => $this->intermediate->id]);
    }

    public function test_the_stat_cards_level_steps_and_package_progress_count_only_the_chosen_swimmer(): void
    {
        $enrolment = $this->enrol($this->aina, 3);
        $this->classFor($enrolment, -3, AttendanceStatus::Present, 'Good kicking');
        $this->classFor($enrolment, -2, AttendanceStatus::Absent);
        $this->classFor($enrolment, -1, AttendanceStatus::Present, 'Floating on back');
        $this->classFor($enrolment, -4, AttendanceStatus::Present, status: BookingStatus::Cancelled);
        $adams = $this->enrol($this->adam, 10);
        $this->classFor($adams, -1, AttendanceStatus::Absent, 'Adam only');

        $html = $this->actingAs($this->me->user)->get(route('member.progress', ['swimmer' => $this->aina->id]))->assertOk()
            ->assertSee('data-progress="'.$this->aina->id.'"', false)
            ->assertSee('Next level: Intermediate')
            ->assertSee('67%')->assertSee('Present in 2 of 3 classes')
            ->assertSee('2 of 3 classes attended')
            ->assertSee('Latest remark: Floating on back')
            ->assertSee('Not taken yet')
            ->assertDontSee('Adam only')->getContent();

        $this->assertMatchesRegularExpression('#data-stat="attended".*?>\s*2\s*<#s', $html);
        $this->assertSame(3, substr_count($html, 'data-history-row='));
        $this->assertMatchesRegularExpression('#aria-current="step".*?Beginner \(current\)#s', $html);
    }

    public function test_switching_swimmers_shows_only_that_swimmers_data(): void
    {
        $ainas = $this->classFor($this->enrol($this->aina, 10), -1, AttendanceStatus::Present, 'Aina remark');
        $adams = $this->classFor($this->enrol($this->adam, 10), -1, AttendanceStatus::Present, 'Adam remark');

        $this->actingAs($this->me->user)->get(route('member.progress', ['swimmer' => $this->adam->id]))->assertOk()
            ->assertSee('data-progress="'.$this->adam->id.'"', false)
            ->assertSee('data-history-row="'.$adams->id.'"', false)->assertSee('Adam remark')
            ->assertDontSee('data-history-row="'.$ainas->id.'"', false)->assertDontSee('Aina remark')
            ->assertSee('data-chip="'.$this->aina->id.'"', false);

        // Default: the first own swimmer.
        $this->get(route('member.progress'))->assertSee('data-progress="'.$this->aina->id.'"', false);
    }

    public function test_another_members_swimmer_is_403_and_never_a_chip(): void
    {
        $theirs = Swimmer::factory()->create(['full_name' => 'Someone Else']);

        $this->actingAs($this->me->user)->get(route('member.progress', ['swimmer' => $theirs->id]))->assertForbidden();
        $this->get(route('member.progress', ['swimmer' => 999999]))->assertNotFound();
        $this->get(route('member.progress'))->assertOk()->assertDontSee('Someone Else')
            ->assertSee('href="'.route('member.progress').'"', false); // the sidebar item is a real link
    }

    public function test_the_final_test_result_is_shown_on_the_package(): void
    {
        $enrolment = $this->enrol($this->aina, 2);
        $this->classFor($enrolment, -2, AttendanceStatus::Present);
        $test = $this->classFor($enrolment, -1, AttendanceStatus::Present);
        $test->forceFill(['test_result' => TestResult::Passed])->save();

        $this->actingAs($this->me->user)->get(route('member.progress'))
            ->assertSee('2 of 2 classes attended')->assertSee('Final test: class 2 on')->assertSee('Passed');
    }

    private function enrol(Swimmer $swimmer, int $classes): Enrolment
    {
        $package = Package::factory()->create(['total_classes' => $classes, 'skill_level_id' => $swimmer->skill_level_id]);

        return Enrolment::factory()->create(['swimmer_id' => $swimmer->id, 'package_id' => $package->id]);
    }

    private function classFor(Enrolment $enrolment, int $days, ?AttendanceStatus $attendance = null, ?string $remark = null, BookingStatus $status = BookingStatus::Confirmed): Booking
    {
        $session = ClassSession::factory()->create(['session_date' => today()->addDays($days)->toDateString(), 'skill_level_id' => $enrolment->package->skill_level_id]);
        $booking = Booking::factory()->create(['swimmer_id' => $enrolment->swimmer_id, 'class_session_id' => $session->id, 'enrolment_id' => $enrolment->id, 'progress_remark' => $remark]);
        $booking->forceFill(['attendance_status' => $attendance, 'status' => $status])->save();

        return $booking;
    }
}
