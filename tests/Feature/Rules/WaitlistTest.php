<?php

namespace Tests\Feature\Rules;

use App\Enums\BookingStatus;
use App\Enums\EnrolmentStatus;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\RescheduleRequest;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Notifications\WaitlistPromoted;
use App\Services\RescheduleService;
use App\Services\WaitlistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/** K2: join and leave a full class's waitlist; a freed seat goes to the first waiting swimmer who can take it. */
class WaitlistTest extends TestCase
{
    use RefreshDatabase;

    private SkillLevel $beginner;

    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 09:00:00');
        $this->beginner = SkillLevel::factory()->create(['name' => 'Beginner']);
        $this->package = Package::factory()->for($this->beginner)->create();
    }

    public function test_a_member_joins_a_full_class_once_sees_the_position_and_can_leave(): void
    {
        $full = $this->classWith(capacity: 1, booked: 1);
        [$member, $swimmer] = $this->swimmerWithEnrolment();
        $this->chooseInStepOne($member, $swimmer);

        $this->actingAs($member->user)->post(route('member.waitlist.store'), ['session_id' => $full->id])
            ->assertSessionHas('status', 'Nur Aina is on the waitlist (number 1). If a seat opens, the class is booked automatically.');
        $this->actingAs($member->user)->post(route('member.waitlist.store'), ['session_id' => $full->id])
            ->assertSessionHas('error', 'Nur Aina is already on the waitlist for this class.');
        $this->assertSame(1, WaitlistEntry::count());

        $this->actingAs($member->user)->get(route('member.book.sessions'))->assertSee('On waitlist (#1)');
        $this->actingAs($member->user)->get(route('member.schedule'))->assertSee('data-waitlist-card', false)->assertSee('#1');

        $this->actingAs($member->user)->delete(route('member.waitlist.destroy', WaitlistEntry::sole()))->assertSessionHas('status', 'Nur Aina left the waitlist.');
        $this->assertSame(0, WaitlistEntry::count());
    }

    public function test_joining_is_refused_for_a_class_with_free_seats(): void
    {
        $open = $this->classWith(capacity: 2, booked: 1);
        [$member, $swimmer] = $this->swimmerWithEnrolment();
        $this->chooseInStepOne($member, $swimmer);

        $this->actingAs($member->user)->post(route('member.waitlist.store'), ['session_id' => $open->id])
            ->assertSessionHas('error', 'This class still has free seats. Select it instead.');
        $this->assertSame(0, WaitlistEntry::count());
    }

    public function test_another_members_entry_cannot_be_removed(): void
    {
        $theirs = $this->waiting($this->classWith(capacity: 1, booked: 1), $this->swimmerWithEnrolment()[1]);
        [$me] = $this->swimmerWithEnrolment();

        $this->actingAs($me->user)->delete(route('member.waitlist.destroy', $theirs))->assertForbidden();
        $this->assertModelExists($theirs);
    }

    public function test_a_member_cancel_promotes_the_first_waiting_swimmer_and_tells_their_member(): void
    {
        $class = $this->classWith(capacity: 1, booked: 0);
        $leaving = $this->bookOn($class);
        [$firstMember, $first] = $this->swimmerWithEnrolment();
        [, $second] = $this->swimmerWithEnrolment();
        $this->waiting($class, $first);
        $secondEntry = $this->waiting($class, $second);

        app(RescheduleService::class)->cancel($leaving);

        $promoted = Booking::where('swimmer_id', $first->id)->where('class_session_id', $class->id)->sole();
        $this->assertSame(BookingStatus::Confirmed, $promoted->status);
        $this->assertSame($first->enrolments()->sole()->id, $promoted->enrolment_id);
        $this->assertSame([$secondEntry->id], WaitlistEntry::pluck('id')->all());
        $this->assertSame(1, $firstMember->user->notifications()->where('type', WaitlistPromoted::class)->count());
        $this->assertSame(1, $class->bookings()->where('status', '!=', BookingStatus::Cancelled)->count());
    }

    public function test_entries_that_cannot_be_promoted_are_skipped_and_kept(): void
    {
        $class = $this->classWith(capacity: 1, booked: 0);
        $leaving = $this->bookOn($class);
        $noPackage = Swimmer::factory()->for(Member::factory())->create();
        [, $clashing] = $this->swimmerWithEnrolment();
        $this->bookOn($this->classAt('10:30', '11:30'), $clashing);
        [, $fullPackage] = $this->swimmerWithEnrolment(totalClasses: 1);
        $this->bookOn(ClassSession::factory()->create(['skill_level_id' => $this->beginner->id, 'session_date' => '2026-12-20']), $fullPackage);
        [, $eligible] = $this->swimmerWithEnrolment();
        $kept = collect([$noPackage, $clashing, $fullPackage])->map(fn (Swimmer $swimmer) => $this->waiting($class, $swimmer)->id)->all();
        $this->waiting($class, $eligible);

        app(RescheduleService::class)->cancel($leaving);

        $this->assertTrue(Booking::where('swimmer_id', $eligible->id)->where('class_session_id', $class->id)->exists());
        $this->assertSame($kept, WaitlistEntry::orderBy('id')->pluck('id')->all());
    }

    public function test_promotion_never_exceeds_capacity_and_also_follows_admin_cancel_and_approved_reschedules(): void
    {
        $class = $this->classWith(capacity: 2, booked: 0);
        $a = $this->bookOn($class);
        $b = $this->bookOn($class);
        $waiting = collect(range(1, 3))->map(fn () => $this->waiting($class, $this->swimmerWithEnrolment()[1]));
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.bookings.cancel', $a))->assertRedirect();
        $this->assertSame(2, $class->bookings()->where('status', '!=', BookingStatus::Cancelled)->count());
        $this->assertSame(2, WaitlistEntry::count());

        $other = $this->classAt('16:00', '17:00', '2026-12-11');
        $request = RescheduleRequest::factory()->create(['booking_id' => $b->id, 'requested_session_id' => $other->id]);
        $this->actingAs($admin)->post(route('admin.reschedule-requests.approve', $request))->assertSessionHas('status');
        $this->assertSame(2, $class->bookings()->where('status', '!=', BookingStatus::Cancelled)->count());
        $this->assertSame([$waiting[2]->id], WaitlistEntry::pluck('id')->all());
    }

    public function test_promotion_is_part_of_the_cancel_transaction(): void
    {
        $class = $this->classWith(capacity: 1, booked: 0);
        $leaving = $this->bookOn($class);
        [$member, $swimmer] = $this->swimmerWithEnrolment();
        $entry = $this->waiting($class, $swimmer);

        try {
            DB::transaction(function () use ($leaving) {
                app(RescheduleService::class)->cancel($leaving);
                throw new RuntimeException('Something failed after the cancel.');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(BookingStatus::Confirmed, $leaving->fresh()->status);
        $this->assertFalse(Booking::where('swimmer_id', $swimmer->id)->exists());
        $this->assertModelExists($entry);
        $this->assertSame(0, $member->user->notifications()->where('type', WaitlistPromoted::class)->count());
    }

    public function test_nobody_is_promoted_without_a_free_seat_and_a_clashing_class_cannot_be_joined(): void
    {
        $full = $this->classWith(capacity: 1, booked: 1);
        $entry = $this->waiting($full, $this->swimmerWithEnrolment()[1]);

        app(WaitlistService::class)->fillFreedSeats($full);
        $this->assertModelExists($entry);
        $this->assertSame(1, $full->bookings()->count());

        [$member, $swimmer] = $this->swimmerWithEnrolment();
        $this->bookOn($this->classAt('10:30', '11:30'), $swimmer);
        $this->chooseInStepOne($member, $swimmer);
        $this->actingAs($member->user)->post(route('member.waitlist.store'), ['session_id' => $full->id])
            ->assertSessionHas('error', 'This class overlaps another class Nur Aina is booked on.');
    }

    public function test_cancelling_the_whole_session_removes_its_waitlist(): void
    {
        $class = $this->classWith(capacity: 1, booked: 1);
        $this->waiting($class, $this->swimmerWithEnrolment()[1]);

        $this->actingAs($this->admin())->post(route('admin.sessions.cancel', $class));

        $this->assertSame(0, WaitlistEntry::count());
    }

    /** @return array{Member, Swimmer} */
    private function swimmerWithEnrolment(int $totalClasses = 10): array
    {
        $member = Member::factory()->create();
        $swimmer = Swimmer::factory()->for($member)->for($this->beginner)->create(['full_name' => 'Nur Aina']);
        $package = $totalClasses === 10 ? $this->package : Package::factory()->for($this->beginner)->create(['total_classes' => $totalClasses]);
        Enrolment::factory()->create(['swimmer_id' => $swimmer->id, 'package_id' => $package->id, 'status' => EnrolmentStatus::Active]);

        return [$member, $swimmer];
    }

    private function chooseInStepOne(Member $member, Swimmer $swimmer): void
    {
        $this->actingAs($member->user)->post(route('member.book.package.store'), ['swimmer_id' => $swimmer->id, 'package_id' => Package::factory()->for($this->beginner)->create()->id]);
    }

    private function classWith(int $capacity, int $booked): ClassSession
    {
        $class = $this->classAt('10:00', '11:00');
        $class->update(['capacity' => $capacity]);
        for ($i = 0; $i < $booked; $i++) {
            $this->bookOn($class);
        }

        return $class;
    }

    private function classAt(string $start, string $end, string $date = '2026-12-10'): ClassSession
    {
        return ClassSession::factory()->create(['skill_level_id' => $this->beginner->id, 'session_date' => $date, 'start_time' => $start.':00', 'end_time' => $end.':00', 'capacity' => 6]);
    }

    private function bookOn(ClassSession $class, ?Swimmer $swimmer = null): Booking
    {
        $swimmer ??= $this->swimmerWithEnrolment()[1];

        return Booking::factory()->create(['swimmer_id' => $swimmer->id, 'class_session_id' => $class->id, 'enrolment_id' => $swimmer->enrolments()->first()?->id ?? Enrolment::factory()->create(['swimmer_id' => $swimmer->id])->id]);
    }

    /** The one admin (class sessions already created it as their creator). */
    private function admin(): User
    {
        return Admin::query()->first()?->user ?? Admin::factory()->create()->user;
    }

    private function waiting(ClassSession $class, Swimmer $swimmer): WaitlistEntry
    {
        return WaitlistEntry::factory()->create(['swimmer_id' => $swimmer->id, 'class_session_id' => $class->id, 'position' => (int) WaitlistEntry::where('class_session_id', $class->id)->max('position') + 1]);
    }
}
