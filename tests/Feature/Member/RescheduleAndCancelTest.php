<?php

namespace Tests\Feature\Member;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\RescheduleStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\RescheduleRequest;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use App\Notifications\BookingCancelledByMember;
use App\Notifications\RescheduleRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** H7: a member requests another slot (saved as pending) or cancels a class after a confirmation step (row kept). */
class RescheduleAndCancelTest extends TestCase
{
    use RefreshDatabase;

    private Member $me;

    private Swimmer $aina;

    private Package $package;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-09 12:00:00');
        $this->me = Member::factory()->create();
        $this->aina = Swimmer::factory()->for($this->me)->create(['full_name' => 'Nur Aina']);
        $this->package = Package::factory()->for(SkillLevel::factory()->state(['name' => 'Beginner']))->create(['total_classes' => 10]);
        $this->booking = $this->bookOn($this->classOn(3));
    }

    public function test_cancel_has_a_confirmation_step_and_keeps_the_row_as_cancelled(): void
    {
        $pending = $this->pendingRequest();

        $this->actingAs($this->me->user)->get(route('member.bookings.cancel', $this->booking))->assertOk()
            ->assertSee('Cancel this class?')->assertSee('Yes, cancel this class')->assertSee('Nur Aina');
        $this->assertSame(BookingStatus::Confirmed, $this->booking->fresh()->status);

        $this->post(route('member.bookings.cancel.store', $this->booking))
            ->assertRedirect(route('member.schedule', ['tab' => 'cancelled']));

        $this->assertSame(BookingStatus::Cancelled, $this->booking->fresh()->status);
        $this->assertSame(1, Booking::whereKey($this->booking->id)->count());
        $this->assertSame(RescheduleStatus::Rejected, $pending->fresh()->status);
        $this->assertSame(BookingCancelledByMember::class, $this->me->user->notifications()->sole()->type);
        $this->get(route('member.schedule', ['tab' => 'cancelled']))->assertSee('data-booking="'.$this->booking->id.'"', false);
    }

    public function test_the_reschedule_page_lists_other_available_classes_at_the_same_level(): void
    {
        $other = $this->classOn(4);
        $hidden = [
            $this->classOn(5, level: SkillLevel::factory()->create()),
            $this->classOn(5, status: ClassSessionStatus::Cancelled),
            $this->classOn(-1),
            $this->full($this->classOn(6)),
            $this->bookOn($this->classOn(7))->classSession,
        ];

        $html = $this->actingAs($this->me->user)->get(route('member.bookings.reschedule', $this->booking))->assertOk()->getContent();

        $this->assertStringContainsString('data-option="'.$other->id.'"', $html);
        $this->assertStringNotContainsString('data-option="'.$this->booking->class_session_id.'"', $html);
        foreach ($hidden as $session) {
            $this->assertStringNotContainsString('data-option="'.$session->id.'"', $html);
        }
    }

    public function test_a_reschedule_request_is_saved_as_pending_and_the_booking_does_not_move(): void
    {
        $target = $this->classOn(4, '17:00:00');

        $this->actingAs($this->me->user)->post(route('member.bookings.reschedule.store', $this->booking), ['class_session_id' => $target->id])
            ->assertRedirect(route('member.schedule'));

        $request = RescheduleRequest::sole();
        $this->assertSame([$this->booking->id, $target->id, '2026-12-13', '17:00:00', RescheduleStatus::Pending], [$request->booking_id, $request->requested_session_id, $request->requested_date->toDateString(), $request->requested_time, $request->status]);
        $this->assertSame($this->booking->class_session_id, $this->booking->fresh()->class_session_id);
        $this->assertSame(RescheduleRequested::class, $this->me->user->notifications()->sole()->type);
        $this->get(route('member.schedule'))->assertSee('data-reschedule-pending', false);

        $this->post(route('member.bookings.reschedule.store', $this->booking), ['class_session_id' => $this->classOn(5)->id])
            ->assertSessionHas('error', 'A reschedule request for this class is already waiting for the club.');
        $this->assertSame(1, RescheduleRequest::count());
    }

    public function test_a_class_that_is_not_an_option_cannot_be_requested(): void
    {
        $this->actingAs($this->me->user);

        foreach ([$this->booking->class_session_id, $this->classOn(4, level: SkillLevel::factory()->create())->id, $this->full($this->classOn(5))->id, 999999] as $id) {
            $this->post(route('member.bookings.reschedule.store', $this->booking), ['class_session_id' => $id])
                ->assertSessionHas('error', 'That class cannot be chosen. Please pick one of the classes listed.');
        }
        $this->post(route('member.bookings.reschedule.store', $this->booking))->assertSessionHasErrors('class_session_id');
        $this->assertSame(0, RescheduleRequest::count());
    }

    public function test_another_members_booking_a_booking_with_attendance_and_a_cancelled_booking_are_refused(): void
    {
        $theirs = Booking::factory()->create(['class_session_id' => $this->classOn(3)->id]);
        $attended = $this->bookOn($this->classOn(4));
        $attended->forceFill(['attendance_status' => AttendanceStatus::Present])->save();
        $cancelled = $this->bookOn($this->classOn(5));
        $cancelled->forceFill(['status' => BookingStatus::Cancelled])->save();
        $target = $this->classOn(6);

        $this->actingAs($this->me->user);
        foreach ([$theirs, $attended, $cancelled] as $booking) {
            $this->get(route('member.bookings.reschedule', $booking))->assertForbidden();
            $this->get(route('member.bookings.cancel', $booking))->assertForbidden();
            $this->post(route('member.bookings.reschedule.store', $booking), ['class_session_id' => $target->id])->assertForbidden();
            $this->post(route('member.bookings.cancel.store', $booking))->assertForbidden();
        }

        $this->assertSame(0, RescheduleRequest::count());
        $this->assertSame(BookingStatus::Confirmed, $theirs->fresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $attended->fresh()->status);
    }

    public function test_a_class_that_already_started_cannot_be_changed(): void
    {
        $started = $this->bookOn($this->classOn(0, '11:00:00'));

        $this->actingAs($this->me->user)->from(route('member.schedule'))->post(route('member.bookings.cancel.store', $started))
            ->assertSessionHas('error', 'This class has already started, so it cannot be changed.');
        $this->post(route('member.bookings.reschedule.store', $started), ['class_session_id' => $this->classOn(4)->id])
            ->assertSessionHas('error', 'This class has already started, so it cannot be changed.');

        $this->assertSame(BookingStatus::Confirmed, $started->fresh()->status);
        $this->assertSame(0, RescheduleRequest::count());
    }

    private function pendingRequest(): RescheduleRequest
    {
        $request = RescheduleRequest::factory()->create(['booking_id' => $this->booking->id]);
        $request->forceFill(['status' => RescheduleStatus::Pending])->save();

        return $request;
    }

    private function full(ClassSession $session): ClassSession
    {
        $session->forceFill(['capacity' => 1])->save();
        Booking::factory()->create(['class_session_id' => $session->id]);

        return $session;
    }

    private function bookOn(ClassSession $session): Booking
    {
        $enrolment = Enrolment::factory()->create(['swimmer_id' => $this->aina->id, 'package_id' => $this->package->id]);

        return Booking::factory()->create(['swimmer_id' => $this->aina->id, 'class_session_id' => $session->id, 'enrolment_id' => $enrolment->id]);
    }

    private function classOn(int $days, string $start = '16:00:00', ?ClassSessionStatus $status = null, ?SkillLevel $level = null): ClassSession
    {
        $session = ClassSession::factory()->create([
            'skill_level_id' => ($level ?? $this->package->skillLevel)->id,
            'session_date' => today()->addDays($days)->toDateString(),
            'start_time' => $start,
            'end_time' => sprintf('%02d:00:00', (int) substr($start, 0, 2) + 1),
            'capacity' => 6,
        ]);
        $session->forceFill(['status' => $status ?? ClassSessionStatus::Scheduled])->save();

        return $session;
    }
}
