<?php

namespace Tests\Feature\Member;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Models\Announcement;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Swimmer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** H1: the member dashboard counts only the signed-in member's own swimmers. */
class MemberDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-09 12:00:00'); // a Wednesday
    }

    public function test_the_numbers_count_only_this_members_swimmers(): void
    {
        $me = Member::factory()->create(['full_name' => 'Farah Aziz']);
        $aina = Swimmer::factory()->for($me)->create();
        $adam = Swimmer::factory()->for($me)->create();

        $ainaCourse = $this->enrol($aina, 'unpaid', '150.00');
        $today = $this->book($ainaCourse, today(), '16:00:00');           // upcoming (next)
        $this->book($ainaCourse, today()->addDay(), '16:00:00');          // upcoming
        $this->book($ainaCourse, today()->subDays(2), '16:00:00', attendance: 'present');
        $this->book($ainaCourse, today()->subDays(3), '16:00:00', attendance: 'absent'); // does not use a class
        $cancelled = $this->book($ainaCourse, today()->addDays(2), '16:00:00');
        $cancelled->forceFill(['status' => BookingStatus::Cancelled])->save();
        $onCancelledSession = $this->book($ainaCourse, today()->addDays(3), '16:00:00');
        $onCancelledSession->classSession->forceFill(['status' => ClassSessionStatus::Cancelled])->save();
        $this->enrol($adam, 'paid', '200.00');                            // 10 left, nothing outstanding

        $other = Swimmer::factory()->create();                            // another member's swimmer
        $theirs = $this->enrol($other, 'unpaid', '999.00');
        $theirBooking = $this->book($theirs, today()->addDay(), '09:00:00');
        $this->book($theirs, today()->subDay(), '09:00:00', attendance: 'present');

        $html = $this->actingAs($me->user)->get(route('member.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('Welcome back, Farah Aziz', $html);
        $this->assertCard($html, 'Upcoming classes', '2', 'Next: Wed 9 Dec, 4:00 PM');
        $this->assertCard($html, 'Classes left', '17', 'In 2 active packages'); // (10 - 3) + 10
        $this->assertCard($html, 'Attendance', '50%', '1 of 2 classes');
        $this->assertCard($html, 'Outstanding', 'RM 150.00', '1 payment to settle');

        $this->assertStringContainsString('data-booking="'.$today->id.'"', $html);
        foreach ([$cancelled, $onCancelledSession, $theirBooking] as $hidden) {
            $this->assertStringNotContainsString('data-booking="'.$hidden->id.'"', $html);
        }
    }

    public function test_a_member_without_classes_sees_empty_numbers(): void
    {
        $me = Member::factory()->create();

        $html = $this->actingAs($me->user)->get(route('member.dashboard'))->assertOk()->getContent();

        $this->assertCard($html, 'Upcoming classes', '0', 'No classes booked');
        $this->assertCard($html, 'Classes left', '0', 'No active package');
        $this->assertCard($html, 'Attendance', 'None yet', 'No classes marked yet');
        $this->assertCard($html, 'Outstanding', 'RM 0.00', 'All payments up to date');
        $this->assertStringContainsString('No classes coming up.', $html);
    }

    public function test_only_announcements_for_members_are_shown(): void
    {
        $me = Member::factory()->create();
        Announcement::factory()->create(['title' => 'Parents evening', 'audience' => 'members']);
        Announcement::factory()->create(['title' => 'Pool closed', 'audience' => 'all']);
        Announcement::factory()->create(['title' => 'Coaches meeting', 'audience' => 'instructors']);

        $this->actingAs($me->user)->get(route('member.dashboard'))
            ->assertSee('Parents evening')->assertSee('Pool closed')->assertDontSee('Coaches meeting');
    }

    public function test_a_member_account_without_a_profile_is_refused(): void
    {
        $this->actingAs(User::factory()->create())->get(route('member.dashboard'))->assertForbidden();
    }

    private function enrol(Swimmer $swimmer, string $paymentStatus, string $fee): Enrolment
    {
        $enrolment = Enrolment::factory()->for($swimmer)->for(Package::factory()->state(['total_classes' => 10, 'fee' => $fee]))->create();
        Payment::factory()->for($enrolment)->create(['amount' => $fee])->forceFill(['status' => $paymentStatus])->save();

        return $enrolment;
    }

    private function book(Enrolment $enrolment, $date, string $start, ?string $attendance = null): Booking
    {
        $session = ClassSession::factory()->create(['session_date' => $date->toDateString(), 'start_time' => $start, 'end_time' => substr($start, 0, 2) + 1 .':00:00']);
        $booking = Booking::factory()->create(['swimmer_id' => $enrolment->swimmer_id, 'enrolment_id' => $enrolment->id, 'class_session_id' => $session->id]);
        $booking->forceFill(['attendance_status' => $attendance])->save();

        return $booking;
    }

    private function assertCard(string $html, string $label, string $value, string $caption): void
    {
        $this->assertMatchesRegularExpression('#>'.preg_quote($label, '#').'</p>\s*<p[^>]*>'.preg_quote($value, '#').'</p>\s*<p[^>]*>'.preg_quote($caption, '#').'#', $html, "{$label}: {$value} / {$caption}");
    }
}
