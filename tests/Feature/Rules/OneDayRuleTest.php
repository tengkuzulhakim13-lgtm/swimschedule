<?php

namespace Tests\Feature\Rules;

use App\Enums\BookingStatus;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\RescheduleRequest;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** K3: a member may reschedule or cancel only up to 24 hours (config) before the class; the admin is exempt. */
class OneDayRuleTest extends TestCase
{
    use RefreshDatabase;

    private Member $me;

    private Swimmer $aina;

    private Enrolment $enrolment;

    private SkillLevel $level;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 09:00:00');
        $this->level = SkillLevel::factory()->create();
        $this->me = Member::factory()->create();
        $this->aina = Swimmer::factory()->for($this->me)->for($this->level)->create(['full_name' => 'Nur Aina']);
        $this->enrolment = Enrolment::factory()->create(['swimmer_id' => $this->aina->id, 'package_id' => Package::factory()->for($this->level)->create()->id]);
    }

    public function test_just_outside_24_hours_a_member_can_cancel_and_request_a_reschedule(): void
    {
        $cancel = $this->bookAt('2026-12-02', '09:01');
        $move = $this->bookAt('2026-12-02', '09:00'); // exactly 24 hours: still allowed
        $target = $this->classAt('2026-12-05', '16:00');

        $this->actingAs($this->me->user)->post(route('member.bookings.cancel.store', $cancel))->assertSessionHas('status', 'The class is cancelled.');
        $this->assertSame(BookingStatus::Cancelled, $cancel->fresh()->status);

        $this->actingAs($this->me->user)->post(route('member.bookings.reschedule.store', $move), ['class_session_id' => $target->id])->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertSame(1, RescheduleRequest::count());
    }

    public function test_just_inside_24_hours_cancel_and_reschedule_are_refused_with_the_cut_off(): void
    {
        $booking = $this->bookAt('2026-12-02', '08:59');
        $target = $this->classAt('2026-12-05', '16:00');
        $message = 'Too late to change: classes can be rescheduled or cancelled up to 24 hours before they start. This class starts Wed 2 Dec, 8:59 AM, so the cut-off was Tue 1 Dec, 8:59 AM. Please contact the club.';

        $this->actingAs($this->me->user)->post(route('member.bookings.cancel.store', $booking))->assertSessionHas('error', $message);
        $this->actingAs($this->me->user)->post(route('member.bookings.reschedule.store', $booking), ['class_session_id' => $target->id])->assertSessionHas('error', $message);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame(0, RescheduleRequest::count());

        $this->actingAs($this->me->user)->get(route('member.bookings.cancel', $booking))->assertSee('data-too-late', false)->assertDontSee('data-confirm-cancel', false);
        $this->actingAs($this->me->user)->get(route('member.bookings.reschedule', $booking))->assertSee('data-too-late', false)->assertDontSee('data-request', false);
        $this->actingAs($this->me->user)->get(route('member.schedule'))->assertSee('Too late to change')->assertDontSee('data-cancel', false)
            ->assertSee('up to 24 hours before they start');
    }

    public function test_the_admin_can_cancel_inside_24_hours(): void
    {
        $booking = $this->bookAt('2026-12-01', '18:00');
        $admin = Admin::query()->first()->user;

        $this->actingAs($admin)->post(route('admin.bookings.cancel', $booking))->assertSessionHas('status');
        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }

    public function test_the_notice_comes_from_config(): void
    {
        config(['swimschedule.change_notice_hours' => 48]);
        $booking = $this->bookAt('2026-12-02', '12:00');

        $this->actingAs($this->me->user)->post(route('member.bookings.cancel.store', $booking))->assertSessionHas('error');
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->actingAs($this->me->user)->get(route('member.schedule'))->assertSee('up to 48 hours before they start');
    }

    private function bookAt(string $date, string $time): Booking
    {
        return Booking::factory()->create(['swimmer_id' => $this->aina->id, 'enrolment_id' => $this->enrolment->id, 'class_session_id' => $this->classAt($date, $time)->id]);
    }

    private function classAt(string $date, string $time): ClassSession
    {
        $end = sprintf('%02d:%s:00', (int) substr($time, 0, 2) + 1, substr($time, 3, 2));

        return ClassSession::factory()->create(['skill_level_id' => $this->level->id, 'session_date' => $date, 'start_time' => $time.':00', 'end_time' => $end, 'capacity' => 6]);
    }
}
