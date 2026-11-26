<?php

namespace Tests\Feature\Instructor;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Models\Announcement;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** G1: the instructor dashboard shows only the signed-in instructor's own classes and numbers. */
class InstructorDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(today()->startOfWeek()->addDays(2)->setTime(12, 0)); // Wednesday noon
    }

    public function test_the_instructor_sees_only_their_own_classes(): void
    {
        $me = $this->instructor('Aisha Rahman');
        $other = $this->instructor('Daniel Lim');
        $mine = $this->classFor($me, today()->addDay(), '16:00:00');
        $theirs = $this->classFor($other, today()->addDay(), '17:00:00');

        $html = $this->actingAs($me->user)->get(route('instructor.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('data-session="'.$mine->id.'"', $html);
        $this->assertStringNotContainsString('data-session="'.$theirs->id.'"', $html);
    }

    public function test_the_numbers_count_only_own_classes(): void
    {
        $me = $this->instructor('Aisha Rahman');
        $other = $this->instructor('Daniel Lim');
        $this->classFor($me, today(), '16:00:00');                    // this week, later today: next class
        $this->classFor($me, today()->addDays(2), '16:00:00');        // this week (Friday)
        $this->classFor($me, today()->addWeek(), '16:00:00');         // next week
        $cancelled = $this->classFor($me, today()->addDay(), '16:00:00');
        $cancelled->forceFill(['status' => ClassSessionStatus::Cancelled])->save();
        $theirs = $this->classFor($other, today()->addDay(), '17:00:00'); // someone else's
        Booking::factory()->create(['class_session_id' => $theirs->id]); // B's swimmer: not in A's Swimmers
        Booking::factory()->create(['class_session_id' => $this->classFor($other, today()->subDay(), '17:00:00')->id]); // B's unmarked class: not in A's Attendance to mark

        $past = $this->classFor($me, today()->subDay(), '16:00:00');  // this week, yesterday
        Booking::factory()->create(['class_session_id' => $past->id]); // attendance not marked yet
        $marked = $this->classFor($me, today()->subDays(2), '16:00:00');
        Booking::factory()->create(['class_session_id' => $marked->id])->forceFill(['attendance_status' => 'present'])->save();

        $upcoming = Booking::factory()->create(['class_session_id' => $this->classFor($me, today()->addDays(3), '09:00:00')->id]);
        Booking::factory()->create(['class_session_id' => $upcoming->class_session_id])
            ->forceFill(['status' => BookingStatus::Cancelled])->save(); // a cancelled booking's swimmer is not counted

        $html = $this->actingAs($me->user)->get(route('instructor.dashboard'))->getContent();

        $this->assertCard($html, 'Classes this week', '5', '5 days'); // Mon, Tue, Wed, Fri, Sat; not the cancelled or next week's
        $this->assertCard($html, 'Swimmers', '1', 'In your classes from today');
        $this->assertCard($html, 'Attendance to mark', '1', 'Past classes');
        $this->assertCard($html, 'Next class', '4:00 PM', 'Today, ');

        $session = $upcoming->classSession;
        $this->assertMatchesRegularExpression('#data-session="'.$session->id.'".*?>\s*1 / '.$session->capacity.'\s*<#s', $html, 'Upcoming table: the cancelled booking is not counted as booked.');
        $this->assertStringNotContainsString('data-session="'.$cancelled->id.'"', $html, 'Upcoming table: a cancelled class is not listed.');
    }

    public function test_alerts_and_instructor_announcements_are_shown(): void
    {
        $me = $this->instructor('Aisha Rahman');
        Announcement::factory()->create(['title' => 'Coaches meeting', 'audience' => 'instructors']);
        Announcement::factory()->create(['title' => 'Parents evening', 'audience' => 'members']);

        $this->actingAs($me->user)->get(route('instructor.dashboard'))
            ->assertSee('Coaches meeting')
            ->assertDontSee('Parents evening');
    }

    public function test_an_instructor_account_without_a_profile_is_refused(): void
    {
        $this->actingAs(User::factory()->instructor()->create())->get(route('instructor.dashboard'))->assertForbidden();
    }

    private function assertCard(string $html, string $label, string $value, string $caption): void
    {
        $this->assertMatchesRegularExpression('#>'.preg_quote($label, '#').'</p>\s*<p[^>]*>'.preg_quote($value, '#').'</p>\s*<p[^>]*>'.preg_quote($caption, '#').'#', $html, "{$label}: {$value} / {$caption}");
    }

    private function instructor(string $name): Instructor
    {
        return User::factory()->instructor()->create()->instructor()->create(['full_name' => $name, 'status' => 'active']);
    }

    private function classFor(Instructor $instructor, $date, string $start): ClassSession
    {
        return ClassSession::factory()->for($instructor)->create([
            'session_date' => $date->toDateString(),
            'start_time' => $start,
            'end_time' => substr($start, 0, 2) + 1 .':00:00',
        ]);
    }
}
