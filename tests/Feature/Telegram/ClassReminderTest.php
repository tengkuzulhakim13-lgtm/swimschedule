<?php

namespace Tests\Feature\Telegram;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\Member;
use App\Models\PaymentSetting;
use App\Models\Pool;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use App\Models\User;
use App\Notifications\ClassReminder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** J5: day-before class reminders on Telegram, with the clock faked. */
class ClassReminderTest extends TestCase
{
    use RefreshDatabase;

    private User $instructorUser;

    private User $memberUser;

    private ClassSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-01 18:00:00');
        config(['services.telegram.bot_token' => '000000:test-token-not-real', 'services.telegram.sender' => 'telegram']);
        $this->instructorUser = User::factory()->instructor()->telegramLinked()->create(['telegram_chat_id' => '9001']);
        $this->memberUser = User::factory()->telegramLinked()->create(['telegram_chat_id' => '9002']);
        $this->session = $this->classOn('2026-12-02', Instructor::factory()->create(['user_id' => $this->instructorUser->id]));
        $member = Member::factory()->create(['user_id' => $this->memberUser->id]);
        $this->book($this->session, Swimmer::factory()->create(['member_id' => $member->id, 'full_name' => 'Ali Junior']));
        $this->book($this->session, Swimmer::factory()->create(['member_id' => $member->id, 'full_name' => 'Siti Junior']));
    }

    public function test_the_member_and_the_instructor_get_one_reminder_each_the_day_before(): void
    {
        $this->telegramAccepts();
        $this->artisan('reminders:send')->expectsOutput('Reminders for 2026-12-02: 2 sent, 0 skipped, 0 failed.')->assertSuccessful();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r['chat_id'] === '9002'
            && str_contains($r['text'], 'Ali Junior, Siti Junior have a class tomorrow, Wed 2 Dec 2026, 10:00 - 11:00 at Lagoon Pool (Beginner)'));
        Http::assertSent(fn (Request $r) => $r['chat_id'] === '9001'
            && str_contains($r['text'], 'you teach a class tomorrow') && str_contains($r['text'], 'Swimmers booked: 2'));
        $this->assertSame(1, $this->memberUser->notifications()->where('type', ClassReminder::class)->count());
    }

    public function test_running_twice_sends_no_duplicates(): void
    {
        $this->telegramAccepts();
        $this->artisan('reminders:send')->assertSuccessful();
        $this->travel(1)->hours();
        $this->artisan('reminders:send')->expectsOutput('Reminders for 2026-12-02: 0 sent, 2 skipped, 0 failed.')->assertSuccessful();

        Http::assertSentCount(2);
    }

    public function test_unlinked_users_get_nothing(): void
    {
        $this->telegramAccepts();
        $this->memberUser->forceFill(['telegram_chat_id' => null, 'telegram_linked_at' => null])->save();
        $this->instructorUser->forceFill(['telegram_chat_id' => null, 'telegram_linked_at' => null])->save();

        $this->artisan('reminders:send')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(0, $this->memberUser->notifications()->count());
    }

    public function test_cancelled_classes_and_cancelled_bookings_get_no_reminder(): void
    {
        $this->telegramAccepts();
        $this->session->forceFill(['status' => ClassSessionStatus::Cancelled])->save();
        $other = $this->classOn('2026-12-02', Instructor::factory()->create(), '14:00:00');
        $this->book($other, Swimmer::factory()->create(['member_id' => $this->memberUser->member->id]), BookingStatus::Cancelled);

        $this->artisan('reminders:send')->assertSuccessful();

        Http::assertNotSent(fn (Request $r) => in_array($r['chat_id'], ['9001', '9002'], true));
    }

    public function test_only_tomorrows_classes_are_reminded(): void
    {
        $this->telegramAccepts();
        $this->travelTo('2026-12-02 18:00:00'); // the class is today now, not tomorrow

        $this->artisan('reminders:send')->assertSuccessful();
        Http::assertNothingSent();

        $this->artisan('reminders:send', ['--date' => '2026-12-02'])->assertSuccessful();
        Http::assertSentCount(2);
    }

    public function test_a_reminder_never_carries_bank_details(): void
    {
        $this->telegramAccepts();
        PaymentSetting::factory()->create(['bank_name' => 'Maybank', 'account_number' => '5140-1234-5678', 'account_name' => 'Swim Club Sdn Bhd']);

        $this->artisan('reminders:send')->assertSuccessful();

        Http::assertSent(fn (Request $r) => true);
        foreach (Http::recorded() as [$request]) {
            foreach (['Maybank', '5140-1234-5678', 'Swim Club Sdn Bhd', 'bank', 'RM'] as $secret) {
                $this->assertStringNotContainsString($secret, $request['text']);
            }
        }
    }

    public function test_a_failed_send_is_retried_on_the_next_run(): void
    {
        Http::fake(['api.telegram.org/*' => Http::sequence()
            ->push(['ok' => false, 'error_code' => 403], 403)->push(['ok' => false, 'error_code' => 403], 403)
            ->push(['ok' => true])->push(['ok' => true])]);

        $this->artisan('reminders:send')->expectsOutput('Reminders for 2026-12-02: 0 sent, 0 skipped, 2 failed.');
        $this->travel(1)->hours();
        $this->artisan('reminders:send')->expectsOutput('Reminders for 2026-12-02: 2 sent, 0 skipped, 0 failed.');
    }

    public function test_the_reminder_runs_hourly_in_the_scheduler(): void
    {
        $this->telegramAccepts();
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command ?? '', 'reminders:send'));

        $this->assertNotNull($event, 'reminders:send is in the scheduler');
        $this->assertSame('0 * * * *', $event->expression);
    }

    private function telegramAccepts(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
    }

    private function classOn(string $date, Instructor $instructor, string $start = '10:00:00'): ClassSession
    {
        return ClassSession::factory()->create([
            'instructor_id' => $instructor->id,
            'pool_id' => Pool::firstOrCreate(['name' => 'Lagoon Pool'], ['lane_count' => 5])->id,
            'skill_level_id' => SkillLevel::firstOrCreate(['name' => 'Beginner'])->id,
            'session_date' => $date,
            'start_time' => $start,
            'end_time' => sprintf('%02d:00:00', (int) $start + 1),
        ]);
    }

    private function book(ClassSession $session, Swimmer $swimmer, BookingStatus $status = BookingStatus::Confirmed): Booking
    {
        return Booking::factory()->create(['class_session_id' => $session->id, 'swimmer_id' => $swimmer->id, 'status' => $status]);
    }
}
