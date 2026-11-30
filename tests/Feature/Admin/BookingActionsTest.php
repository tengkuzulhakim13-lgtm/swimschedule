<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\RescheduleStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\RescheduleRequest;
use App\Models\User;
use App\Services\Messaging\DevInbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** F12: edit and cancel bookings; approve and reject reschedule requests. */
class BookingActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_cancelling_sets_the_status_keeps_the_row_and_tells_the_member(): void
    {
        Log::spy();
        $booking = $this->booking(linked: true);

        $this->asAdmin()->post(route('admin.bookings.cancel', $booking))->assertSessionHas('status');

        $this->assertModelExists($booking);
        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $user = $booking->swimmer->member->user;
        $this->assertSame('Booking cancelled', $user->notifications()->sole()->data['title']);
        $this->assertSame($user->telegram_chat_id, app(DevInbox::class)->messages()[0]['chat_id']);
        Log::shouldNotHaveReceived('info');
    }

    public function test_the_admin_may_cancel_a_class_that_is_today(): void
    {
        $booking = $this->booking(date: today());

        $this->asAdmin()->post(route('admin.bookings.cancel', $booking));

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }

    public function test_a_cancelled_booking_cannot_be_cancelled_or_edited_again(): void
    {
        $booking = $this->booking();
        $booking->forceFill(['status' => BookingStatus::Cancelled])->save();

        $this->asAdmin()->post(route('admin.bookings.cancel', $booking))->assertForbidden();
        $this->asAdmin()->get(route('admin.bookings.edit', $booking))->assertForbidden();
    }

    public function test_a_booking_with_attendance_cannot_be_edited_but_can_be_cancelled(): void
    {
        $booking = $this->booking();
        $booking->forceFill(['attendance_status' => 'present'])->save();

        $this->asAdmin()->get(route('admin.bookings.edit', $booking))->assertForbidden();
        $this->asAdmin()->post(route('admin.bookings.cancel', $booking))->assertSessionHas('status');
    }

    public function test_editing_changes_the_status_and_moves_to_a_class_with_room(): void
    {
        $booking = $this->booking();
        $target = $this->sessionLike($booking->classSession, today()->addDays(3));

        $this->asAdmin()->get(route('admin.bookings.edit', $booking))->assertOk()->assertSee(today()->addDays(3)->format('D j M Y'));
        $this->asAdmin()->put(route('admin.bookings.update', $booking), ['status' => 'confirmed', 'class_session_id' => $target->id])
            ->assertRedirect(route('admin.bookings.index'));

        $booking->refresh();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame($target->id, $booking->class_session_id);
    }

    public function test_editing_refuses_a_full_or_cancelled_class_and_a_cancelled_status(): void
    {
        $booking = $this->booking();
        $full = $this->sessionLike($booking->classSession, today()->addDays(3), capacity: 1);
        Booking::factory()->create(['class_session_id' => $full->id]);
        $cancelled = $this->sessionLike($booking->classSession, today()->addDays(4));
        $cancelled->forceFill(['status' => ClassSessionStatus::Cancelled])->save();

        $this->asAdmin()->put(route('admin.bookings.update', $booking), ['status' => 'confirmed', 'class_session_id' => $full->id])
            ->assertSessionHasErrors(['class_session_id' => 'The class on '.$full->session_date->format('D j M Y').' 16:00 is full, so the booking cannot move there.']);
        $this->asAdmin()->put(route('admin.bookings.update', $booking), ['status' => 'confirmed', 'class_session_id' => $cancelled->id])
            ->assertSessionHasErrors('class_session_id');
        $this->asAdmin()->put(route('admin.bookings.update', $booking), ['status' => 'cancelled', 'class_session_id' => $booking->class_session_id])
            ->assertSessionHasErrors('status');

        $this->assertSame($booking->class_session_id, $booking->fresh()->class_session_id);
    }

    public function test_approving_moves_the_booking_to_the_requested_class_and_tells_the_member(): void
    {
        $booking = $this->booking();
        $target = $this->sessionLike($booking->classSession, today()->addWeek(), start: '17:00:00');
        $request = $this->request($booking, today()->addWeek(), '17:00:00');

        $this->asAdmin()->post(route('admin.reschedule-requests.approve', $request))->assertSessionHas('status');

        $this->assertSame(RescheduleStatus::Approved, $request->fresh()->status);
        $this->assertSame($target->id, $booking->fresh()->class_session_id);
        $this->assertSame('Reschedule approved', $booking->swimmer->member->user->notifications()->sole()->data['title']);
    }

    public function test_approving_moves_the_booking_to_exactly_the_class_the_member_chose_when_two_share_a_slot(): void
    {
        $booking = $this->booking();
        $poolA = $this->sessionLike($booking->classSession, today()->addWeek(), start: '17:00:00');
        $poolB = $this->sessionLike($booking->classSession, today()->addWeek(), start: '17:00:00');
        $this->assertNotSame($poolA->pool_id, $poolB->pool_id);
        $request = $this->request($booking, today()->addWeek(), '17:00:00');
        $request->forceFill(['requested_session_id' => $poolB->id])->save();

        $this->asAdmin()->post(route('admin.reschedule-requests.approve', $request))->assertSessionHas('status');

        $this->assertSame($poolB->id, $booking->fresh()->class_session_id);
        $this->assertSame($poolB->id, $request->fresh()->requestedSession->id);
    }

    public function test_an_old_request_without_the_class_id_still_matches_by_level_date_and_time(): void
    {
        $booking = $this->booking();
        $target = $this->sessionLike($booking->classSession, today()->addWeek(), start: '17:00:00');
        $request = $this->request($booking, today()->addWeek(), '17:00:00');
        $this->assertNull($request->requested_session_id);

        $this->asAdmin()->post(route('admin.reschedule-requests.approve', $request))->assertSessionHas('status');

        $this->assertSame($target->id, $booking->fresh()->class_session_id);
    }

    public function test_approving_is_refused_when_the_requested_class_is_full_cancelled_or_missing(): void
    {
        $booking = $this->booking();
        $full = $this->sessionLike($booking->classSession, today()->addWeek(), start: '17:00:00', capacity: 1);
        Booking::factory()->create(['class_session_id' => $full->id]);
        $toFull = $this->request($booking, today()->addWeek(), '17:00:00');
        $cancelled = $this->sessionLike($booking->classSession, today()->addDays(8), start: '17:00:00');
        $cancelled->forceFill(['status' => ClassSessionStatus::Cancelled])->save();
        $toCancelled = $this->request($booking, today()->addDays(8), '17:00:00');
        $toNothing = $this->request($booking, today()->addDays(9), '09:00:00');

        foreach ([[$toFull, 'is full'], [$toCancelled, 'is cancelled'], [$toNothing, 'There is no']] as [$request, $reason]) {
            $this->asAdmin()->post(route('admin.reschedule-requests.approve', $request))
                ->assertSessionHas('error', fn (string $message) => str_contains($message, $reason));
            $this->assertSame(RescheduleStatus::Pending, $request->fresh()->status);
        }

        $this->assertSame($booking->class_session_id, $booking->fresh()->class_session_id);
        $this->assertSame(0, $booking->swimmer->member->user->notifications()->count());
    }

    public function test_rejecting_updates_the_status_and_keeps_the_booking(): void
    {
        $booking = $this->booking(linked: true);
        $request = $this->request($booking, today()->addWeek(), '17:00:00');

        $this->asAdmin()->post(route('admin.reschedule-requests.reject', $request))->assertSessionHas('status');

        $this->assertSame(RescheduleStatus::Rejected, $request->fresh()->status);
        $this->assertSame($booking->class_session_id, $booking->fresh()->class_session_id);
        $this->assertSame('Reschedule not approved', $booking->swimmer->member->user->notifications()->sole()->data['title']);
        $this->assertCount(1, app(DevInbox::class)->messages());
    }

    public function test_a_decided_request_cannot_be_decided_again(): void
    {
        $request = $this->request($this->booking(), today()->addWeek(), '17:00:00');
        $request->forceFill(['status' => RescheduleStatus::Rejected])->save();

        $this->asAdmin()->post(route('admin.reschedule-requests.approve', $request))->assertForbidden();
        $this->asAdmin()->post(route('admin.reschedule-requests.reject', $request))->assertForbidden();
    }

    public function test_the_tables_show_the_actions(): void
    {
        $booking = $this->booking();
        $request = $this->request($booking, today()->addWeek(), '17:00:00');

        $this->asAdmin()->get(route('admin.bookings.index'))
            ->assertSee(route('admin.bookings.edit', $booking))
            ->assertSee(route('admin.bookings.cancel', $booking));
        $this->asAdmin()->get(route('admin.bookings.index', ['tab' => 'reschedule']))
            ->assertSee(route('admin.reschedule-requests.approve', $request))
            ->assertSee(route('admin.reschedule-requests.reject', $request));
    }

    private function booking(bool $linked = false, $date = null): Booking
    {
        $session = ClassSession::factory()->create(['session_date' => ($date ?? today()->addDays(2))->toDateString(), 'start_time' => '16:00:00', 'end_time' => '17:00:00', 'capacity' => 6]);
        $booking = Booking::factory()->create(['class_session_id' => $session->id]);
        $booking->forceFill(['status' => BookingStatus::Pending])->save();

        if ($linked) {
            $booking->swimmer->member->user->forceFill(['telegram_chat_id' => '777', 'telegram_linked_at' => now()])->save();
        }

        return $booking->fresh(['swimmer.member.user', 'classSession']);
    }

    private function sessionLike(ClassSession $session, $date, string $start = '16:00:00', int $capacity = 6): ClassSession
    {
        return ClassSession::factory()->create([
            'skill_level_id' => $session->skill_level_id,
            'session_date' => $date->toDateString(),
            'start_time' => $start,
            'end_time' => substr($start, 0, 2) + 1 .':00:00',
            'capacity' => $capacity,
        ]);
    }

    private function request(Booking $booking, $date, string $time): RescheduleRequest
    {
        $request = $booking->rescheduleRequests()->make(['requested_date' => $date->toDateString(), 'requested_time' => $time]);
        $request->forceFill(['status' => RescheduleStatus::Pending])->save();

        return $request;
    }

    private function asAdmin(): static
    {
        return $this->actingAs(User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create());
    }
}
