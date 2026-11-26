<?php

namespace Tests\Feature\Instructor;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\SkillLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** G6: attendance and remark save on the booking, the skill level on the swimmer; only the assigned instructor (or the admin). */
class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private Instructor $me;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-09 12:00:00');
        $this->me = User::factory()->instructor()->create()->instructor()->create(['full_name' => 'Aisha Rahman', 'status' => 'active']);
    }

    public function test_attendance_and_remark_save_on_the_booking_and_the_skill_level_on_the_swimmer(): void
    {
        $session = $this->classOn('2026-12-09');
        $present = Booking::factory()->create(['class_session_id' => $session->id]);
        $absent = Booking::factory()->create(['class_session_id' => $session->id]);
        $advanced = SkillLevel::factory()->create(['name' => 'Advanced']);

        $this->actingAs($this->me->user)->post(route('instructor.attendance.store', $session), [
            'attendance' => [$present->id => 'present', $absent->id => 'absent'],
            'remark' => [$present->id => '  Good kicking  ', $absent->id => ''],
            'level' => [$present->id => $advanced->id, $absent->id => $absent->swimmer->skill_level_id],
        ])->assertRedirect(route('instructor.roster', ['session' => $session->id]))->assertSessionHas('status', 'Attendance saved for 2 swimmers.');

        $present->refresh();
        $this->assertSame(AttendanceStatus::Present, $present->attendance_status);
        $this->assertSame('Good kicking', $present->progress_remark);
        $this->assertSame($advanced->id, $present->swimmer->skill_level_id);
        $this->assertSame(AttendanceStatus::Absent, $absent->fresh()->attendance_status);
        $this->assertNull($absent->fresh()->progress_remark);
    }

    public function test_bookings_of_other_sessions_and_cancelled_bookings_are_not_touched(): void
    {
        $session = $this->classOn('2026-12-09');
        $elsewhere = Booking::factory()->create(['class_session_id' => $this->classOn('2026-12-08')->id]);
        $cancelled = Booking::factory()->create(['class_session_id' => $session->id]);
        $cancelled->forceFill(['status' => BookingStatus::Cancelled])->save();

        $this->actingAs($this->me->user)->post(route('instructor.attendance.store', $session), [
            'attendance' => [$elsewhere->id => 'present', $cancelled->id => 'present'],
        ]);

        $this->assertNull($elsewhere->fresh()->attendance_status);
        $this->assertNull($cancelled->fresh()->attendance_status);
    }

    public function test_an_unassigned_instructor_is_refused(): void
    {
        $theirs = ClassSession::factory()->create(['session_date' => '2026-12-09']);
        $booking = Booking::factory()->create(['class_session_id' => $theirs->id]);

        $this->actingAs($this->me->user)->post(route('instructor.attendance.store', $theirs), ['attendance' => [$booking->id => 'present']])->assertForbidden();
        $this->actingAs($this->me->user)->post(route('instructor.test-result.store', $booking), ['result' => 'not_passed'])->assertForbidden();

        $this->assertNull($booking->fresh()->attendance_status);
    }

    public function test_the_admin_may_mark_attendance_through_the_same_rule(): void
    {
        $session = $this->classOn('2026-12-09');
        $admin = User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create();

        $this->assertTrue($admin->can('markAttendance', $session));
        $this->assertFalse(User::factory()->create()->can('markAttendance', $session), 'A member never may.');
    }

    public function test_attendance_opens_on_the_day_of_the_class(): void
    {
        $future = $this->classOn('2026-12-10');
        $booking = Booking::factory()->create(['class_session_id' => $future->id]);

        $this->actingAs($this->me->user)->post(route('instructor.attendance.store', $future), ['attendance' => [$booking->id => 'present']])->assertForbidden();

        $html = $this->actingAs($this->me->user)->get(route('instructor.roster', ['session' => $future->id]))->getContent();
        $this->assertStringContainsString('Attendance can be marked from the day of the class.', $html);
        $this->assertStringNotContainsString('data-save-attendance', $html);
    }

    public function test_the_roster_has_present_absent_remark_level_and_one_save_button(): void
    {
        $session = $this->classOn('2026-12-09');
        $booking = Booking::factory()->create(['class_session_id' => $session->id]);

        $html = $this->actingAs($this->me->user)->get(route('instructor.roster', ['session' => $session->id]))->getContent();

        $this->assertSame(1, preg_match_all('#<button[^>]*data-save-attendance#', $html));
        $this->assertStringContainsString('name="attendance['.$booking->id.']" value="present"', $html);
        $this->assertStringContainsString('name="attendance['.$booking->id.']" value="absent"', $html);
        $this->assertStringContainsString('name="remark['.$booking->id.']"', $html);
        $this->assertStringContainsString('name="level['.$booking->id.']"', $html);
    }

    private function classOn(string $date): ClassSession
    {
        return ClassSession::factory()->for($this->me)->create(['session_date' => $date, 'start_time' => '10:00:00', 'end_time' => '11:00:00', 'capacity' => 6]);
    }
}
