<?php

namespace Tests\Feature\Rules;

use App\Enums\ClassSessionStatus;
use App\Enums\PaymentChoice;
use App\Exceptions\BookingMoveRefused;
use App\Exceptions\BookingRefused;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Instructor;
use App\Models\Member;
use App\Models\Package;
use App\Models\Pool;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use App\Models\User;
use App\Services\Admin\BookingMover;
use App\Services\BookingService;
use App\Services\Member\RescheduleOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** K1: sessions never overlap for the same instructor or pool, and a swimmer never has two overlapping classes. */
class ConflictCheckTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Instructor $aisha;

    private Pool $poolA;

    private SkillLevel $beginner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 09:00:00');
        $this->admin = Admin::factory()->create()->user;
        $this->aisha = Instructor::factory()->create(['full_name' => 'Aisha Rahman']);
        $this->poolA = Pool::factory()->create(['name' => 'Pool A']);
        $this->beginner = SkillLevel::factory()->create(['name' => 'Beginner']);
    }

    public function test_an_overlap_for_the_same_instructor_is_refused_and_named(): void
    {
        $this->classAt('16:00', '17:00');

        $this->actingAs($this->admin)->from(route('admin.sessions.index'))
            ->post(route('admin.sessions.store'), $this->form('16:30', '17:30', pool: Pool::factory()->create()->id))
            ->assertRedirect(route('admin.sessions.index'))
            ->assertSessionHas('conflict', 'Conflict: Aisha Rahman already teaches Beginner on Thu 10 Dec, 16:00–17:00 in Pool A. Choose another time or instructor.');

        $this->assertSame(1, ClassSession::count());
        $this->actingAs($this->admin)->get(route('admin.sessions.index'))->assertSee('data-conflict-banner', false);
    }

    public function test_an_overlap_in_the_same_pool_is_refused_and_named(): void
    {
        $this->classAt('16:00', '17:00');

        $this->actingAs($this->admin)->post(route('admin.sessions.store'), $this->form('15:30', '16:30', instructor: Instructor::factory()->create()->id))
            ->assertSessionHas('conflict', 'Conflict: Pool A is already used by Beginner (Aisha Rahman) on Thu 10 Dec, 16:00–17:00. Choose another time or pool.');

        $this->assertSame(1, ClassSession::count());
    }

    public function test_back_to_back_and_other_days_are_allowed_and_cancelled_sessions_are_ignored(): void
    {
        $this->classAt('16:00', '17:00');
        $this->classAt('18:00', '19:00')->forceFill(['status' => ClassSessionStatus::Cancelled])->save();

        $this->actingAs($this->admin)->post(route('admin.sessions.store'), $this->form('17:00', '18:00'))->assertSessionMissing('conflict');
        $this->actingAs($this->admin)->post(route('admin.sessions.store'), $this->form('18:00', '19:00'))->assertSessionMissing('conflict');
        $this->actingAs($this->admin)->post(route('admin.sessions.store'), $this->form('16:00', '17:00', date: '2026-12-11'))->assertSessionMissing('conflict');

        $this->assertSame(5, ClassSession::count());
    }

    public function test_an_edit_does_not_conflict_with_itself_but_is_refused_into_an_overlap(): void
    {
        $session = $this->classAt('16:00', '17:00');
        $this->classAt('18:00', '19:00');

        $this->actingAs($this->admin)->put(route('admin.sessions.update', $session), $this->form('16:00', '17:30'))->assertSessionMissing('conflict');
        $this->assertSame('17:30:00', $session->fresh()->end_time);

        $this->actingAs($this->admin)->put(route('admin.sessions.update', $session), $this->form('17:30', '18:30'))->assertSessionHas('conflict');
        $this->assertSame('16:00:00', $session->fresh()->start_time);
    }

    public function test_a_swimmer_cannot_choose_a_class_that_overlaps_one_already_booked(): void
    {
        [$member, $swimmer] = $this->memberWithBooking('16:00', '17:00');
        $other = $this->classAt('16:30', '17:30', Instructor::factory()->create(), Pool::factory()->create());

        $this->actingAs($member->user)->post(route('member.book.package.store'), ['swimmer_id' => $swimmer->id, 'package_id' => Package::factory()->for($this->beginner)->create()->id]);
        $this->actingAs($member->user)->post(route('member.book.sessions.select'), ['session_id' => $other->id])
            ->assertSessionHas('error', 'This class overlaps Thu 10 Dec, 4:00 PM, which Nur Aina is already booked on.');
    }

    public function test_confirm_and_book_more_refuse_a_clash_with_a_booked_class(): void
    {
        [$member, $swimmer, , $enrolment] = $this->memberWithBooking('16:00', '17:00');
        $other = $this->classAt('16:30', '17:30', Instructor::factory()->create(), Pool::factory()->create());
        $newPackage = Package::factory()->for($this->beginner)->create();

        $this->assertThrows(fn () => app(BookingService::class)->confirm($member, $swimmer, $newPackage, [$other->id], PaymentChoice::PayLater), BookingRefused::class);
        $this->assertThrows(fn () => app(BookingService::class)->addClasses($member, $enrolment, [$other->id]), BookingRefused::class);
        $this->assertSame(1, Booking::count());
    }

    public function test_reschedule_options_and_the_admin_approval_skip_clashing_classes(): void
    {
        [, $swimmer, , $enrolment] = $this->memberWithBooking('16:00', '17:00');
        $moving = Booking::factory()->create(['swimmer_id' => $swimmer->id, 'enrolment_id' => $enrolment->id, 'class_session_id' => $this->classAt('10:00', '11:00', date: '2026-12-12')->id]);
        $clashing = $this->classAt('16:30', '17:30', Instructor::factory()->create(), Pool::factory()->create());
        $free = $this->classAt('18:00', '19:00', Instructor::factory()->create(), Pool::factory()->create());

        $options = app(RescheduleOptions::class)->for($moving->load('enrolment'))->modelKeys();
        $this->assertNotContains($clashing->id, $options);
        $this->assertContains($free->id, $options);

        $this->assertThrows(fn () => app(BookingMover::class)->moveInto($moving, $clashing->id), BookingMoveRefused::class);
        app(BookingMover::class)->moveInto($moving, $free->id);
        $this->assertSame($free->id, $moving->fresh()->class_session_id);
    }

    /** @return array{Member, Swimmer, Package, Enrolment} a member whose swimmer Nur Aina is booked on 10 Dec at the given time */
    private function memberWithBooking(string $start, string $end): array
    {
        $member = Member::factory()->create();
        $swimmer = Swimmer::factory()->for($member)->for($this->beginner)->create(['full_name' => 'Nur Aina']);
        $package = Package::factory()->for($this->beginner)->create();
        $enrolment = Enrolment::factory()->create(['swimmer_id' => $swimmer->id, 'package_id' => $package->id]);
        Booking::factory()->create(['swimmer_id' => $swimmer->id, 'enrolment_id' => $enrolment->id, 'class_session_id' => $this->classAt($start, $end)->id]);

        return [$member, $swimmer, $package, $enrolment];
    }

    private function classAt(string $start, string $end, ?Instructor $instructor = null, ?Pool $pool = null, string $date = '2026-12-10'): ClassSession
    {
        return ClassSession::factory()->create([
            'instructor_id' => ($instructor ?? $this->aisha)->id, 'pool_id' => ($pool ?? $this->poolA)->id, 'skill_level_id' => $this->beginner->id,
            'session_date' => $date, 'start_time' => $start.':00', 'end_time' => $end.':00', 'capacity' => 6,
        ]);
    }

    private function form(string $start, string $end, ?int $instructor = null, ?int $pool = null, string $date = '2026-12-10'): array
    {
        return [
            'skill_level_id' => $this->beginner->id, 'instructor_id' => $instructor ?? $this->aisha->id, 'pool_id' => $pool ?? $this->poolA->id,
            'session_date' => $date, 'start_time' => $start, 'end_time' => $end, 'capacity' => 6,
        ];
    }
}
