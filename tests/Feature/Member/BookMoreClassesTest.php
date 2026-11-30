<?php

namespace Tests\Feature\Member;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\Payment;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use App\Services\EnrolmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** H11: book the remaining classes of an own active enrolment; bookings only, never more than the package allows. */
class BookMoreClassesTest extends TestCase
{
    use RefreshDatabase;

    private Member $me;

    private Swimmer $aina;

    private Package $package;

    private Enrolment $enrolment;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-09 12:00:00');
        $this->me = Member::factory()->create();
        $this->aina = Swimmer::factory()->for($this->me)->create(['full_name' => 'Nur Aina']);
        $this->package = Package::factory()->for(SkillLevel::factory()->state(['name' => 'Beginner']))->create(['name' => 'Learn to Swim', 'total_classes' => 4]);
        $this->enrolment = $this->enrol($this->aina);
        $this->payment = Payment::factory()->create(['enrolment_id' => $this->enrolment->id, 'amount' => '150.00']);
        $this->payment->forceFill(['status' => PaymentStatus::PayLater])->save();
    }

    public function test_classes_left_ignore_cancelled_and_absent_classes(): void
    {
        $this->bookOn($this->classOn(-2), attendance: AttendanceStatus::Present);
        $this->bookOn($this->classOn(-1), attendance: AttendanceStatus::Absent);
        $this->bookOn($this->classOn(1));
        $this->bookOn($this->classOn(2), status: BookingStatus::Cancelled);

        $this->assertSame(2, app(EnrolmentService::class)->classesLeft($this->enrolment->fresh()));
    }

    public function test_the_button_shows_only_for_own_active_enrolments_with_room(): void
    {
        $full = $this->enrol(Swimmer::factory()->for($this->me)->create());
        foreach (range(1, 4) as $day) {
            $this->bookOn($this->classOn($day), $full);
        }
        $completed = $this->enrol($this->aina, EnrolmentStatus::Completed, Package::factory()->create());
        $cancelled = $this->enrol($this->aina, EnrolmentStatus::Cancelled, Package::factory()->create());
        $theirs = $this->enrol(Swimmer::factory()->create());

        $html = $this->actingAs($this->me->user)->get(route('member.schedule'))->assertOk()->getContent();

        $this->assertStringContainsString('data-enrolment="'.$this->enrolment->id.'"', $html);
        $this->assertStringContainsString('0 of 4 classes booked, 4 left', $html);
        foreach ([$full, $completed, $cancelled, $theirs] as $hidden) {
            $this->assertStringNotContainsString('data-enrolment="'.$hidden->id.'"', $html);
            $this->post(route('member.enrolments.book-more', $hidden))->assertForbidden();
        }
    }

    public function test_added_classes_are_bookings_on_the_same_enrolment_with_no_new_payment(): void
    {
        $first = $this->bookOn($this->classOn(1));
        [$a, $b] = [$this->classOn(3), $this->classOn(5)];

        $this->actingAs($this->me->user)->post(route('member.enrolments.book-more', $this->enrolment))->assertRedirect(route('member.book.sessions'));
        $this->get(route('member.book.sessions'))->assertOk()->assertSee('Book more classes for Learn to Swim - choose up to 3 more.');
        $this->post(route('member.book.sessions.select'), ['session_id' => $a->id]);
        $this->post(route('member.book.sessions.select'), ['session_id' => $b->id]);
        $this->get(route('member.book.payment'))->assertRedirect(route('member.book.sessions'));

        $this->post(route('member.book.more.store'))->assertRedirect(route('member.schedule'));

        $this->assertSame(3, Booking::where('enrolment_id', $this->enrolment->id)->where('status', BookingStatus::Confirmed)->count());
        $this->assertSame(1, Enrolment::where('swimmer_id', $this->aina->id)->count());
        $this->assertSame(1, Payment::count());
        $this->assertSame(PaymentStatus::PayLater, $this->payment->fresh()->status);
        $this->assertNull(session('booking'));

        $html = $this->get(route('member.schedule'))->getContent();
        $this->assertSame(1, substr_count($html, 'data-final-test'));
        $last = Booking::where('class_session_id', $b->id)->sole();
        $this->assertMatchesRegularExpression('#data-booking="'.$last->id.'".*?data-final-test#s', $html);
        $this->assertDoesNotMatchRegularExpression('#data-booking="'.$first->id.'"[^<]*>(?:(?!data-booking=).)*data-final-test#s', $html);
    }

    public function test_more_than_the_classes_left_is_refused_in_step_2_and_on_confirm(): void
    {
        $this->bookOn($this->classOn(1));
        $this->bookOn($this->classOn(2));
        $this->bookOn($this->classOn(3));
        [$a, $b] = [$this->classOn(5), $this->classOn(6)];

        $this->actingAs($this->me->user)->post(route('member.enrolments.book-more', $this->enrolment));
        $this->post(route('member.book.sessions.select'), ['session_id' => $a->id]);
        $this->post(route('member.book.sessions.select'), ['session_id' => $b->id])
            ->assertSessionHas('error', 'You can choose up to 1 more classes for Learn to Swim. Remove one to choose another.');

        // A tampered session with two classes is refused on confirm and nothing is saved.
        $this->withSession(['booking' => ['swimmer_id' => $this->aina->id, 'package_id' => $this->package->id, 'enrolment_id' => $this->enrolment->id, 'session_ids' => [$a->id, $b->id]]])
            ->post(route('member.book.more.store'))->assertSessionHas('error', 'You can add up to 1 more classes to Learn to Swim.');
        $this->assertSame(3, Booking::where('enrolment_id', $this->enrolment->id)->count());
    }

    public function test_a_full_class_or_an_enrolment_no_longer_active_is_refused_with_nothing_saved(): void
    {
        $ok = $this->classOn(4);
        $full = $this->classOn(5);
        $full->forceFill(['capacity' => 1])->save();
        Booking::factory()->create(['class_session_id' => $full->id]);
        $before = Booking::count();

        $this->actingAs($this->me->user)->withSession($this->moreSession([$ok->id, $full->id]))
            ->post(route('member.book.more.store'))->assertSessionHas('error', fn ($m) => str_contains($m, 'is now full'));
        $this->assertSame($before, Booking::count());

        $this->enrolment->forceFill(['status' => EnrolmentStatus::Completed])->save();
        $this->withSession($this->moreSession([$ok->id]))->post(route('member.book.more.store'))->assertRedirect(route('member.book.package'));
        $this->assertSame($before, Booking::count());
    }

    private function moreSession(array $ids): array
    {
        return ['booking' => ['swimmer_id' => $this->aina->id, 'package_id' => $this->package->id, 'enrolment_id' => $this->enrolment->id, 'session_ids' => $ids]];
    }

    private function enrol(Swimmer $swimmer, EnrolmentStatus $status = EnrolmentStatus::Active, ?Package $package = null): Enrolment
    {
        $enrolment = Enrolment::factory()->create(['swimmer_id' => $swimmer->id, 'package_id' => ($package ?? $this->package)->id]);
        $enrolment->forceFill(['status' => $status])->save();

        return $enrolment;
    }

    private function bookOn(ClassSession $session, ?Enrolment $enrolment = null, ?AttendanceStatus $attendance = null, BookingStatus $status = BookingStatus::Confirmed): Booking
    {
        $enrolment ??= $this->enrolment;
        $booking = Booking::factory()->create(['swimmer_id' => $enrolment->swimmer_id, 'class_session_id' => $session->id, 'enrolment_id' => $enrolment->id]);
        $booking->forceFill(['attendance_status' => $attendance, 'status' => $status])->save();

        return $booking;
    }

    private function classOn(int $days): ClassSession
    {
        $session = ClassSession::factory()->create([
            'skill_level_id' => $this->package->skill_level_id,
            'session_date' => today()->addDays($days)->toDateString(),
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'capacity' => 6,
        ]);
        $session->forceFill(['status' => ClassSessionStatus::Scheduled])->save();

        return $session;
    }
}
