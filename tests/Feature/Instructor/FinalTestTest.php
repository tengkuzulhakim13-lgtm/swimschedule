<?php

namespace Tests\Feature\Instructor;

use App\Enums\AttendanceStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\TestResult;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Instructor;
use App\Models\SwimmerCertificate;
use App\Models\User;
use App\Services\Messaging\DevInbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** G6: Pass and Not passed on the final test class, and the certificate (business rule 17). */
class FinalTestTest extends TestCase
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

    public function test_passing_creates_exactly_one_certificate_with_name_date_and_level_and_completes_the_enrolment(): void
    {
        Log::spy();
        [$enrolment, $classes] = $this->course(total: 3);
        $enrolment->swimmer->member->user->forceFill(['telegram_chat_id' => '321', 'telegram_linked_at' => now()])->save();
        $this->mark($classes, ['present', 'present', 'present']);

        $this->pass($classes->last())->assertSessionHas('status');

        $certificate = SwimmerCertificate::sole();
        $this->assertSame($enrolment->id, $certificate->enrolment_id);
        $this->assertSame($enrolment->swimmer->full_name, $certificate->swimmer_name);
        $this->assertSame($enrolment->package->skillLevel->name, $certificate->level_name);
        $this->assertSame($enrolment->package->name, $certificate->package_name);
        $this->assertSame('2026-12-09', $certificate->issued_on->toDateString());
        $this->assertSame($this->me->user_id, $certificate->issued_by);
        $this->assertSame(TestResult::Passed, $classes->last()->fresh()->test_result);
        $this->assertSame(EnrolmentStatus::Completed, $enrolment->fresh()->status);
        $this->assertNotNull($enrolment->fresh()->completed_at);

        $user = $enrolment->swimmer->member->user;
        $this->assertSame('Certificate issued', $user->notifications()->sole()->data['title']);
        $this->assertStringContainsString($certificate->number(), app(DevInbox::class)->messages()[0]['text']);
        Log::shouldNotHaveReceived('info');
    }

    public function test_a_second_pass_creates_no_second_certificate(): void
    {
        [, $classes] = $this->course(total: 2);
        $this->mark($classes, ['present', 'present']);

        $this->pass($classes->last());
        $this->pass($classes->last())->assertSessionHas('error', 'This enrolment is already completed; its certificate was issued.');

        $this->assertSame(1, SwimmerCertificate::count());
    }

    public function test_nothing_is_saved_and_no_one_is_told_when_the_certificate_insert_fails(): void
    {
        [$enrolment, $classes] = $this->course(total: 2);
        $this->mark($classes, ['present', 'present']);
        SwimmerCertificate::creating(fn () => throw new \RuntimeException('Certificate insert failed.'));

        $this->pass($classes->last())->assertServerError();

        $this->assertRefusedCleanly($enrolment, $classes->last());
        $this->assertNull($enrolment->fresh()->completed_at);
        $this->assertSame(0, $enrolment->swimmer->member->user->notifications()->count());
        $this->assertSame([], app(DevInbox::class)->messages());
    }

    public function test_pass_is_refused_if_an_earlier_class_was_missed(): void
    {
        [$enrolment, $classes] = $this->course(total: 3);
        $this->mark($classes, ['present', 'absent', 'present']);

        $this->pass($classes->last())->assertSessionHas('error', fn ($message) => str_contains($message, 'Class 2') && str_contains($message, 'not marked Present'));

        $this->assertRefusedCleanly($enrolment, $classes->last());
    }

    public function test_pass_is_refused_if_the_test_class_is_absent(): void
    {
        [$enrolment, $classes] = $this->course(total: 2);
        $this->mark($classes, ['present', 'absent']);

        $this->pass($classes->last())->assertSessionHas('error', 'Mark the swimmer Present on this class and save attendance first.');

        $this->assertRefusedCleanly($enrolment, $classes->last());
    }

    public function test_pass_is_refused_when_not_all_classes_are_booked_or_on_a_class_that_is_not_the_final_test(): void
    {
        [$enrolment, $classes] = $this->course(total: 3, booked: 2);
        $this->mark($classes, ['present', 'present']);

        $this->pass($classes->last())->assertSessionHas('error', "Only 2 of the package's 3 classes are booked.");
        $this->pass($classes->first())->assertSessionHas('error', 'Pass and Not passed are only for the final test class.');

        $this->assertRefusedCleanly($enrolment, $classes->last());
    }

    public function test_pass_is_refused_if_the_enrolment_is_already_completed(): void
    {
        [$enrolment, $classes] = $this->course(total: 2);
        $this->mark($classes, ['present', 'present']);
        $enrolment->forceFill(['status' => EnrolmentStatus::Completed])->save();

        $this->pass($classes->last())->assertSessionHas('error', 'This enrolment is already completed; its certificate was issued.');

        $this->assertSame(0, SwimmerCertificate::count());
    }

    public function test_not_passed_records_the_result_creates_no_certificate_and_leaves_the_enrolment_open(): void
    {
        [$enrolment, $classes] = $this->course(total: 2);
        $this->mark($classes, ['present', 'present']);

        $this->actingAs($this->me->user)->post(route('instructor.test-result.store', $classes->last()), ['result' => 'not_passed'])
            ->assertSessionHas('status', 'Not passed was recorded. The enrolment stays open.');

        $this->assertSame(TestResult::NotPassed, $classes->last()->fresh()->test_result);
        $this->assertSame(EnrolmentStatus::Active, $enrolment->fresh()->status);
        $this->assertSame(0, SwimmerCertificate::count());
    }

    public function test_the_roster_shows_pass_only_on_the_final_test_and_disables_it_with_the_reason(): void
    {
        [, $classes] = $this->course(total: 2);
        $this->mark($classes, ['present', 'absent']);

        $first = $this->actingAs($this->me->user)->get(route('instructor.roster', ['session' => $classes->first()->class_session_id]))->getContent();
        $this->assertStringNotContainsString('data-pass', $first);

        $last = $this->actingAs($this->me->user)->get(route('instructor.roster', ['session' => $classes->last()->class_session_id]))->getContent();
        $this->assertMatchesRegularExpression('#<button[^>]*form="test-passed-'.$classes->last()->id.'"[^>]*disabled#', $last);
        $this->assertStringContainsString('Mark the swimmer Present on this class and save attendance first.', $last);
        $this->assertStringContainsString('form="test-not_passed-'.$classes->last()->id.'"', $last);
    }

    private function assertRefusedCleanly(Enrolment $enrolment, Booking $test): void
    {
        $this->assertSame(0, SwimmerCertificate::count());
        $this->assertNull($test->fresh()->test_result);
        $this->assertSame(EnrolmentStatus::Active, $enrolment->fresh()->status);
    }

    private function pass(Booking $booking)
    {
        return $this->actingAs($this->me->user)->post(route('instructor.test-result.store', $booking), ['result' => 'passed']);
    }

    /** @param  list<string>  $marks */
    private function mark($classes, array $marks): void
    {
        foreach ($classes as $index => $booking) {
            $booking->forceFill(['attendance_status' => AttendanceStatus::from($marks[$index])])->save();
        }
    }

    /** An active enrolment of a package with $total classes and $booked of them booked with this instructor, one per day up to today. */
    private function course(int $total, ?int $booked = null): array
    {
        $enrolment = Enrolment::factory()->create();
        $enrolment->forceFill(['status' => EnrolmentStatus::Active])->save();
        $enrolment->package->update(['total_classes' => $total]);

        $classes = collect(range($booked ?? $total, 1))->map(fn ($daysAgo) => Booking::factory()->create([
            'enrolment_id' => $enrolment->id,
            'swimmer_id' => $enrolment->swimmer_id,
            'class_session_id' => ClassSession::factory()->for($this->me)->create(['session_date' => today()->subDays($daysAgo - 1)->toDateString(), 'start_time' => '10:00:00', 'end_time' => '11:00:00'])->id,
        ]))->values();

        return [$enrolment->fresh(['swimmer.member.user', 'package.skillLevel']), $classes];
    }
}
