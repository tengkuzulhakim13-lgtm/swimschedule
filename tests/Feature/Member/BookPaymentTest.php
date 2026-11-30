<?php

namespace Tests\Feature\Member;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Instructor;
use App\Models\Member;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pool;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use App\Models\User;
use App\Notifications\BookingConfirmed;
use App\Notifications\PaymentCreated;
use App\Services\Messaging\DevInbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** H5: booking step 3. Confirming saves one enrolment, its bookings and ONE payment in one transaction, or nothing. */
class BookPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Member $me;

    private Swimmer $aina;

    private Package $package;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
        $this->withoutVite();
        $this->travelTo('2026-12-09 12:00:00');
        $this->admin = User::factory()->admin()->create();
        $this->me = Member::factory()->create(['full_name' => 'Farah Hassan']);
        $this->aina = Swimmer::factory()->for($this->me)->create(['full_name' => 'Nur Aina']);
        $this->package = Package::factory()->for(SkillLevel::factory()->state(['name' => 'Beginner']))
            ->create(['name' => 'Learn to Swim', 'fee' => '150.00', 'total_classes' => 3]);
    }

    public function test_the_summary_shows_the_swimmer_package_price_and_classes_with_the_final_test_last(): void
    {
        [$first, $second] = [$this->classOn(1), $this->classOn(3)];

        $html = $this->choose([$second->id, $first->id])->get(route('member.book.payment'))
            ->assertOk()->assertSee('Nur Aina')->assertSee('Learn to Swim')->assertSee('RM 150.00')
            ->assertSee('data-book-later', false)->getContent();

        $this->assertLessThan(strpos($html, 'data-chosen-class="'.$second->id.'"'), strpos($html, 'data-chosen-class="'.$first->id.'"'));
        $this->assertSame(1, substr_count($html, 'data-final-test'));
        $this->assertGreaterThan(strpos($html, 'data-chosen-class="'.$second->id.'"'), strpos($html, 'data-final-test'));
    }

    public function test_step_3_needs_step_1_and_at_least_one_class(): void
    {
        $this->actingAs($this->me->user)->get(route('member.book.payment'))->assertRedirect(route('member.book.package'));
        $this->choose([])->get(route('member.book.payment'))->assertRedirect(route('member.book.sessions'))->assertSessionHas('error', 'Choose at least one class.');

        $this->choose([])->post(route('member.book.payment.store'), ['payment_choice' => 'pay_later'])
            ->assertSessionHas('error', 'Choose at least one class.');
        $this->assertNothingSaved();
    }

    public function test_pay_later_creates_the_enrolment_its_bookings_and_exactly_one_pay_later_payment(): void
    {
        $classes = [$this->classOn(1), $this->classOn(2), $this->classOn(3)];

        $response = $this->choose(array_map(fn ($c) => $c->id, $classes))->post(route('member.book.payment.store'), ['payment_choice' => 'pay_later']);

        $payment = Payment::sole();
        $response->assertRedirect(route('member.book.confirmation', $payment));
        $enrolment = Enrolment::sole();
        $this->assertSame([$this->aina->id, $this->package->id, EnrolmentStatus::Active], [$enrolment->swimmer_id, $enrolment->package_id, $enrolment->status]);
        $this->assertSame(3, Booking::where('enrolment_id', $enrolment->id)->where('swimmer_id', $this->aina->id)->where('status', BookingStatus::Confirmed)->count());
        $this->assertSame(3, Booking::count());
        $this->assertSame([$enrolment->id, PaymentStatus::PayLater, '150.00'], [$payment->enrolment_id, $payment->status, $payment->amount]);
        $this->assertNull(session('booking'));
    }

    public function test_pay_now_creates_an_unpaid_payment_and_the_confirmation_shows_the_reference(): void
    {
        $this->choose([$this->classOn(1)->id])->post(route('member.book.payment.store'), ['payment_choice' => 'pay_now']);

        $payment = Payment::sole();
        $this->assertSame(PaymentStatus::Unpaid, $payment->status);
        $this->get(route('member.book.confirmation', $payment))->assertOk()
            ->assertSee('SS-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT))
            ->assertSee('Nur Aina')->assertSee('Learn to Swim')->assertSee('Class 1 of 3')
            ->assertSee('href="'.route('member.payments.pay', $payment).'"', false)->assertSee('Unpaid');
    }

    public function test_nothing_is_saved_when_one_chosen_class_became_full_cancelled_or_booked(): void
    {
        $ok = $this->classOn(1);

        $full = $this->classOn(2, capacity: 1);
        Booking::factory()->create(['class_session_id' => $full->id]);
        $this->assertRefused([$ok->id, $full->id], 'is now full');

        $cancelled = $this->classOn(2, '18:00:00');
        $this->choose([$ok->id, $cancelled->id]);
        $cancelled->forceFill(['status' => ClassSessionStatus::Cancelled])->save();
        $this->assertRefused([$ok->id, $cancelled->id], 'no longer available');

        $booked = $this->classOn(3);
        $old = Booking::factory()->create(['swimmer_id' => $this->aina->id, 'class_session_id' => $booked->id]);
        $old->forceFill(['status' => BookingStatus::Cancelled])->save();
        $this->assertRefused([$ok->id, $booked->id], 'already booked on');
    }

    public function test_more_classes_than_the_package_allows_are_refused(): void
    {
        $ids = array_map(fn ($day) => $this->classOn($day)->id, [1, 2, 3, 4]);

        $this->assertRefused($ids, 'You can book up to 3 classes for Learn to Swim.');
    }

    public function test_an_active_enrolment_for_the_same_package_is_refused(): void
    {
        Enrolment::factory()->create(['swimmer_id' => $this->aina->id, 'package_id' => $this->package->id])->forceFill(['status' => EnrolmentStatus::Active])->save();
        $before = Enrolment::count();

        $this->choose([$this->classOn(1)->id])->post(route('member.book.payment.store'), ['payment_choice' => 'pay_later'])
            ->assertSessionHas('error', 'Nur Aina already has an active Learn to Swim enrolment. Book its remaining classes from My schedule.');
        $this->assertSame([$before, 0, 0], [Enrolment::count(), Booking::count(), Payment::count()]);
    }

    public function test_another_members_swimmer_cannot_be_booked_and_their_confirmation_is_403(): void
    {
        $other = Swimmer::factory()->create();
        $session = $this->classOn(1);

        $this->actingAs($this->me->user)->withSession(['booking' => ['swimmer_id' => $other->id, 'package_id' => $this->package->id, 'session_ids' => [$session->id]]])
            ->post(route('member.book.payment.store'), ['payment_choice' => 'pay_later'])
            ->assertRedirect(route('member.book.package'));
        $this->assertNothingSaved();

        $foreign = Payment::factory()->create();
        $this->actingAs($this->me->user)->get(route('member.book.confirmation', $foreign))->assertForbidden();
    }

    public function test_a_payment_choice_is_required(): void
    {
        $this->choose([$this->classOn(1)->id])->post(route('member.book.payment.store'), ['payment_choice' => 'paid'])
            ->assertSessionHasErrors(['payment_choice' => 'Choose Pay now or Pay later.']);
        $this->post(route('member.book.payment.store'))->assertSessionHasErrors('payment_choice');
        $this->assertNothingSaved();
    }

    public function test_the_member_and_the_admin_are_notified_without_logging_the_text(): void
    {
        Log::spy();
        $this->me->user->forceFill(['telegram_chat_id' => '555', 'telegram_linked_at' => now()])->save();

        $this->choose([$this->classOn(1)->id])->post(route('member.book.payment.store'), ['payment_choice' => 'pay_later']);

        $this->assertSame(BookingConfirmed::class, $this->me->user->notifications()->sole()->type);
        $this->assertSame(PaymentCreated::class, $this->admin->notifications()->sole()->type);
        $message = app(DevInbox::class)->messages()[0];
        $this->assertSame('555', $message['chat_id']);
        $this->assertStringContainsString('Nur Aina is booked on 1 Learn to Swim class', $message['text']);
        Log::shouldNotHaveReceived('info');
    }

    /** @param  list<int>  $ids */
    private function assertRefused(array $ids, string $reason): void
    {
        $before = [Enrolment::count(), Booking::count(), Payment::count()];

        $this->choose($ids)->post(route('member.book.payment.store'), ['payment_choice' => 'pay_later'])
            ->assertRedirect(route('member.book.payment'));
        $this->assertStringContainsString($reason, session('error'));
        $this->assertSame($before, [Enrolment::count(), Booking::count(), Payment::count()], 'The transaction must roll back.');
    }

    private function assertNothingSaved(): void
    {
        $this->assertSame([0, 0, 0], [Enrolment::count(), Booking::count(), Payment::count()]);
    }

    /** @param  list<int>  $ids */
    private function choose(array $ids): static
    {
        return $this->actingAs($this->me->user)->withSession(['booking' => ['swimmer_id' => $this->aina->id, 'package_id' => $this->package->id, 'session_ids' => $ids]]);
    }

    private function classOn(int $days, string $start = '16:00:00', int $capacity = 6): ClassSession
    {
        $session = ClassSession::factory()->create([
            'instructor_id' => Instructor::factory()->create()->id,
            'pool_id' => Pool::factory()->create()->id,
            'skill_level_id' => $this->package->skill_level_id,
            'session_date' => today()->addDays($days)->toDateString(),
            'start_time' => $start,
            'end_time' => sprintf('%02d:00:00', (int) substr($start, 0, 2) + 1),
            'capacity' => $capacity,
        ]);
        $session->forceFill(['status' => ClassSessionStatus::Scheduled])->save();

        return $session;
    }
}
