<?php

namespace Tests\Feature\Member;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\Swimmer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** H6: My schedule shows only the member's own swimmers' classes, by tab, with class numbers and a print view. */
class MemberScheduleTest extends TestCase
{
    use RefreshDatabase;

    private Member $me;

    private Swimmer $aina;

    private Enrolment $enrolment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-09 12:00:00');
        $this->me = Member::factory()->create();
        $this->aina = Swimmer::factory()->for($this->me)->create(['full_name' => 'Nur Aina']);
        $package = Package::factory()->create(['total_classes' => 10]);
        $this->enrolment = Enrolment::factory()->create(['swimmer_id' => $this->aina->id, 'package_id' => $package->id]);
    }

    public function test_only_own_swimmers_classes_appear(): void
    {
        $mine = $this->book(1);
        $mySecondSwimmer = $this->book(2, swimmer: Swimmer::factory()->for($this->me)->create(['full_name' => 'Adam Rahman']));
        $theirs = Booking::factory()->create(['class_session_id' => $this->classOn(1)->id]);

        $html = $this->actingAs($this->me->user)->get(route('member.schedule'))->assertOk()->getContent();

        $this->assertStringContainsString('data-booking="'.$mine->id.'"', $html);
        $this->assertStringContainsString('data-booking="'.$mySecondSwimmer->id.'"', $html);
        $this->assertStringNotContainsString('data-booking="'.$theirs->id.'"', $html);
        foreach (['past', 'cancelled'] as $tab) {
            $this->get(route('member.schedule', ['tab' => $tab]))->assertDontSee('data-booking="'.$theirs->id.'"', false);
        }
        $this->get(route('member.schedule.print'))->assertOk()->assertDontSee('data-booking="'.$theirs->id.'"', false);
    }

    public function test_tabs_split_upcoming_past_and_cancelled(): void
    {
        $later = $this->book(0, '16:00:00');
        $earlier = $this->book(0, '10:00:00');
        $past = $this->book(-3, attendance: AttendanceStatus::Present);
        $cancelledBooking = $this->book(4, status: BookingStatus::Cancelled);
        $cancelledSession = $this->book(5, sessionStatus: ClassSessionStatus::Cancelled);

        $this->actingAs($this->me->user);
        $this->assertTab('upcoming', [$later], [$earlier, $past, $cancelledBooking, $cancelledSession]);
        $this->assertTab('past', [$earlier, $past], [$later, $cancelledBooking, $cancelledSession]);
        $this->assertTab('cancelled', [$cancelledBooking, $cancelledSession], [$later, $earlier, $past]);
        $this->get(route('member.schedule', ['tab' => 'all']))->assertSessionHasErrors('tab');
    }

    public function test_upcoming_classes_show_class_numbers_the_final_test_and_the_actions(): void
    {
        $this->book(-2, attendance: AttendanceStatus::Present);
        $this->book(3, status: BookingStatus::Cancelled);
        $last = $this->book(7);
        $this->book(1);

        $html = $this->actingAs($this->me->user)->get(route('member.schedule'))->assertOk()
            ->assertSee('Class 2 of 10')->assertSee('Class 3 of 10')->assertDontSee('Class 4 of 10')
            ->assertSee('data-one-day-rule', false)->assertSee('at least one day before the class')
            ->assertSee('data-reschedule', false)->assertSee('data-cancel', false)->getContent();

        $this->assertSame(1, substr_count($html, 'data-final-test'));
        $this->assertMatchesRegularExpression('#data-booking="'.$last->id.'".*?data-final-test#s', $html);
    }

    public function test_download_opens_the_print_view_and_print_uses_the_browser(): void
    {
        $this->book(1);

        $this->actingAs($this->me->user)->get(route('member.schedule'))
            ->assertSee('href="'.route('member.schedule.print', ['tab' => 'upcoming']).'"', false)
            ->assertSee('x-on:click="print()"', false)
            ->assertSee('href="'.route('member.schedule').'"', false); // sidebar link is real

        $this->get(route('member.schedule.print', ['tab' => 'upcoming']))->assertOk()
            ->assertSee('data-print-view', false)->assertSee('printPage(true)', false)
            ->assertSee('Print or save as PDF')->assertDontSee('data-reschedule', false);
    }

    private function assertTab(string $tab, array $shown, array $hidden): void
    {
        $html = $this->get(route('member.schedule', ['tab' => $tab]))->assertOk()->getContent();

        foreach ($shown as $booking) {
            $this->assertStringContainsString('data-booking="'.$booking->id.'"', $html, "$tab should show booking {$booking->id}");
        }
        foreach ($hidden as $booking) {
            $this->assertStringNotContainsString('data-booking="'.$booking->id.'"', $html, "$tab should hide booking {$booking->id}");
        }
    }

    private function book(int $days, string $start = '16:00:00', BookingStatus $status = BookingStatus::Confirmed, ?ClassSessionStatus $sessionStatus = null, ?AttendanceStatus $attendance = null, ?Swimmer $swimmer = null): Booking
    {
        $booking = Booking::factory()->create([
            'swimmer_id' => ($swimmer ?? $this->aina)->id,
            'class_session_id' => $this->classOn($days, $start, $sessionStatus)->id,
            'enrolment_id' => $swimmer ? Enrolment::factory()->create(['swimmer_id' => $swimmer->id])->id : $this->enrolment->id,
        ]);
        $booking->forceFill(['status' => $status, 'attendance_status' => $attendance])->save();

        return $booking;
    }

    private function classOn(int $days, string $start = '16:00:00', ?ClassSessionStatus $status = null): ClassSession
    {
        $session = ClassSession::factory()->create([
            'session_date' => today()->addDays($days)->toDateString(),
            'start_time' => $start,
            'end_time' => sprintf('%02d:00:00', (int) substr($start, 0, 2) + 1),
        ]);
        $session->forceFill(['status' => $status ?? ClassSessionStatus::Scheduled])->save();

        return $session;
    }
}
