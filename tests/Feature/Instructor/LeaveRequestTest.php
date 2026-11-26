<?php

namespace Tests\Feature\Instructor;

use App\Enums\LeaveStatus;
use App\Models\Instructor;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** G7: leave requests save as pending, dates are checked, and only the owner cancels a pending one. */
class LeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    private Instructor $me;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 09:00:00');
        $this->me = $this->instructor();
    }

    public function test_a_request_saves_as_pending_for_the_signed_in_instructor(): void
    {
        $this->actingAs($this->me->user)->post(route('instructor.leave.store'), ['start_date' => '2026-12-19', 'end_date' => '2026-12-20', 'reason' => 'Family trip', 'status' => 'approved', 'instructor_id' => 999])
            ->assertRedirect(route('instructor.leave.index'));

        $leave = $this->me->leaveRequests()->sole();
        $this->assertSame(LeaveStatus::Pending, $leave->status);
        $this->assertSame(['2026-12-19', '2026-12-20', 'Family trip'], [$leave->start_date->toDateString(), $leave->end_date->toDateString(), $leave->reason]);

        $this->actingAs($this->me->user)->get(route('instructor.leave.index'))->assertSee('19 - 20 Dec 2026')->assertSee('Pending');
    }

    public function test_the_end_date_cannot_be_before_the_start_date(): void
    {
        $this->actingAs($this->me->user)->post(route('instructor.leave.store'), ['start_date' => '2026-12-20', 'end_date' => '2026-12-19'])
            ->assertSessionHasErrors(['end_date' => 'The to date cannot be before the from date.']);
        $this->actingAs($this->me->user)->post(route('instructor.leave.store'), ['start_date' => '2026-11-30', 'end_date' => '2026-12-02'])
            ->assertSessionHasErrors('start_date');
        $this->actingAs($this->me->user)->post(route('instructor.leave.store'), ['start_date' => '2026-12-20', 'end_date' => '2026-12-20'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, LeaveRequest::count());
    }

    public function test_only_the_owner_can_cancel_and_only_while_pending(): void
    {
        $mine = $this->leaveFor($this->me);
        $theirs = $this->leaveFor($this->instructor());
        $approved = $this->leaveFor($this->me, LeaveStatus::Approved);

        $this->actingAs($this->me->user)->post(route('instructor.leave.cancel', $theirs))->assertForbidden();
        $this->actingAs($this->me->user)->post(route('instructor.leave.cancel', $approved))->assertForbidden();
        $this->actingAs($this->me->user)->post(route('instructor.leave.cancel', $mine))->assertRedirect(route('instructor.leave.index'));

        $this->assertSame(LeaveStatus::Cancelled, $mine->fresh()->status);
        $this->assertSame(LeaveStatus::Pending, $theirs->fresh()->status);
        $this->assertSame(LeaveStatus::Approved, $approved->fresh()->status);
    }

    public function test_the_history_shows_only_own_requests_with_cancel_on_pending_ones(): void
    {
        $pending = $this->leaveFor($this->me);
        $approved = $this->leaveFor($this->me, LeaveStatus::Approved);
        $theirs = $this->leaveFor($this->instructor());

        $html = $this->actingAs($this->me->user)->get(route('instructor.leave.index'))->getContent();

        $this->assertStringContainsString('data-leave="'.$pending->id.'"', $html);
        $this->assertStringContainsString('data-leave="'.$approved->id.'"', $html);
        $this->assertStringNotContainsString('data-leave="'.$theirs->id.'"', $html);
        $this->assertStringContainsString(route('instructor.leave.cancel', $pending), $html);
        $this->assertStringNotContainsString(route('instructor.leave.cancel', $approved), $html);
        $this->assertStringContainsString('Classes that fall on leave days will be reassigned by the admin.', $html);
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('instructor/leave'), '#').'"\s+aria-current="page"#', $html);
    }

    private function leaveFor(Instructor $instructor, LeaveStatus $status = LeaveStatus::Pending): LeaveRequest
    {
        $leave = $instructor->leaveRequests()->make(['start_date' => '2026-12-10', 'end_date' => '2026-12-11', 'reason' => 'Rest']);
        $leave->status = $status;
        $leave->save();

        return $leave;
    }

    private function instructor(): Instructor
    {
        return User::factory()->instructor()->create()->instructor()->create(['full_name' => 'Coach', 'status' => 'active']);
    }
}
