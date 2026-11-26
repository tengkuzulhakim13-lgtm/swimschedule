<?php

namespace Tests\Feature\Database;

use App\Enums\BookingStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Payment;
use App\Models\RescheduleRequest;
use App\Models\Swimmer;
use App\Models\SwimmerCertificate;
use App\Models\WaitlistEntry;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SwimmerBookingTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_has_many_swimmers(): void
    {
        $member = Member::factory()->has(Swimmer::factory()->count(2))->create();
        $member->swimmers()->create(['skill_level_id' => $member->swimmers->first()->skill_level_id, 'full_name' => 'Nur Aina', 'date_of_birth' => '2016-04-02']);

        $this->assertCount(3, $member->fresh()->swimmers);
        $this->assertTrue($member->swimmers->first()->member->is($member));
    }

    public function test_a_duplicate_booking_for_the_same_swimmer_and_session_is_rejected(): void
    {
        $booking = Booking::factory()->create();

        $this->expectException(QueryException::class);

        Booking::factory()->create([
            'swimmer_id' => $booking->swimmer_id,
            'class_session_id' => $booking->class_session_id,
            'enrolment_id' => $booking->enrolment_id,
        ]);
    }

    public function test_the_same_swimmer_can_book_a_different_session(): void
    {
        $booking = Booking::factory()->create();

        Booking::factory()->create(['swimmer_id' => $booking->swimmer_id, 'enrolment_id' => $booking->enrolment_id]);

        $this->assertCount(2, $booking->enrolment->bookings);
    }

    public function test_a_duplicate_waitlist_entry_is_rejected(): void
    {
        $entry = WaitlistEntry::factory()->create();

        $this->expectException(QueryException::class);

        WaitlistEntry::factory()->create(['swimmer_id' => $entry->swimmer_id, 'class_session_id' => $entry->class_session_id, 'position' => 2]);
    }

    public function test_a_second_payment_for_the_same_enrolment_is_rejected(): void
    {
        $payment = Payment::factory()->create();

        $this->expectException(QueryException::class);

        Payment::factory()->create(['enrolment_id' => $payment->enrolment_id]);
    }

    public function test_a_second_certificate_for_the_same_enrolment_is_rejected(): void
    {
        $certificate = SwimmerCertificate::factory()->create();

        $this->expectException(QueryException::class);

        SwimmerCertificate::factory()->create(['enrolment_id' => $certificate->enrolment_id]);
    }

    public function test_a_booking_belongs_to_an_enrolment_not_a_package(): void
    {
        $booking = Booking::factory()->create()->fresh();

        $this->assertFalse(Schema::hasColumn('bookings', 'package_id'));
        $this->assertTrue($booking->enrolment->swimmer->is($booking->swimmer));
        $this->assertNotNull($booking->enrolment->package);
        $this->assertInstanceOf(ClassSession::class, $booking->classSession);
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertNull($booking->test_result);
    }

    public function test_an_enrolment_reaches_its_payment_and_certificate(): void
    {
        $certificate = SwimmerCertificate::factory()->create();
        $enrolment = $certificate->enrolment;
        Payment::factory()->paid()->create(['enrolment_id' => $enrolment->id, 'amount' => 150]);

        $enrolment = $enrolment->fresh();
        $this->assertSame(EnrolmentStatus::Completed, $enrolment->status);
        $this->assertSame('150.00', $enrolment->payment->amount);
        $this->assertSame(PaymentStatus::Paid, $enrolment->payment->status);
        $this->assertTrue($enrolment->certificate->is($certificate));
        $this->assertSame($enrolment->swimmer->full_name, $certificate->swimmer_name);
        $this->assertSame($enrolment->package->skillLevel->name, $certificate->level_name);
        $this->assertTrue($enrolment->swimmer->certificates->first()->is($certificate));
    }

    public function test_a_reschedule_request_belongs_to_a_booking(): void
    {
        $request = RescheduleRequest::factory()->create();

        $this->assertTrue($request->booking->rescheduleRequests->first()->is($request));
    }

    public function test_unknown_status_values_are_rejected(): void
    {
        $enrolment = Enrolment::factory()->create();
        $session = ClassSession::factory()->create();

        $rows = [
            'payments' => ['enrolment_id' => $enrolment->id, 'amount' => '150', 'status' => 'refunded'],
            'bookings' => ['swimmer_id' => $enrolment->swimmer_id, 'class_session_id' => $session->id, 'enrolment_id' => $enrolment->id, 'status' => 'maybe', 'booked_at' => now()],
            'enrolments' => ['swimmer_id' => $enrolment->swimmer_id, 'package_id' => $enrolment->package_id, 'status' => 'paused'],
        ];

        foreach ($rows as $table => $row) {
            try {
                DB::table($table)->insert($row);
                $this->fail("An unknown status was accepted in [{$table}].");
            } catch (QueryException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_history_cannot_disappear_when_a_swimmer_is_deleted(): void
    {
        $booking = Booking::factory()->create();

        $this->expectException(QueryException::class);

        $booking->swimmer->delete();
    }
}
