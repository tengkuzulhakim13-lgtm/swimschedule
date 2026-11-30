<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\PublicHoliday;
use App\Models\User;
use App\Services\Messaging\DevInbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** F9: the class sessions table and Cancel (the row stays; booked members are told). */
class ClassSessionListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_table_lists_sessions_from_today_on_with_a_status_badge(): void
    {
        $tomorrow = $this->sessionOn(today()->addDay());
        $past = $this->sessionOn(today()->subDay());
        $cancelled = $this->sessionOn(today()->addDays(2));
        $cancelled->forceFill(['status' => ClassSessionStatus::Cancelled])->save();

        $html = $this->asAdmin()->get(route('admin.sessions.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#data-session="'.$tomorrow->id.'".*?Scheduled#s', $html);
        $this->assertMatchesRegularExpression('#data-session="'.$cancelled->id.'".*?Cancelled#s', $html);
        $this->assertStringNotContainsString('data-session="'.$past->id.'"', $html);
        $this->assertStringNotContainsString('Conflict check is not switched on yet', $html);
    }

    public function test_cancelling_changes_the_status_and_keeps_the_row(): void
    {
        $session = $this->sessionOn(today()->addDay());

        $this->asAdmin()->post(route('admin.sessions.cancel', $session))->assertRedirect(route('admin.sessions.index'));

        $this->assertModelExists($session);
        $this->assertSame(ClassSessionStatus::Cancelled, $session->fresh()->status);
        $this->assertMatchesRegularExpression('#data-session="'.$session->id.'".*?Cancelled#s', $this->asAdmin()->get(route('admin.sessions.index'))->getContent());
    }

    public function test_bookings_stay_and_booked_members_are_notified_in_the_app_and_on_telegram(): void
    {
        Log::spy();
        $session = $this->sessionOn(today()->addDay());
        $linked = Booking::factory()->for($session)->create();
        $linked->swimmer->member->user->forceFill(['telegram_chat_id' => '555', 'telegram_linked_at' => now()])->save();
        $unlinked = Booking::factory()->for($session)->create();
        $cancelledBooking = Booking::factory()->for($session)->create();
        $cancelledBooking->forceFill(['status' => BookingStatus::Cancelled])->save();

        $this->asAdmin()->post(route('admin.sessions.cancel', $session));

        $this->assertSame($linked->status, $linked->fresh()->status, 'Bookings are left as they are.');
        $this->assertCount(1, $linked->swimmer->member->user->notifications);
        $this->assertSame('Class cancelled', $linked->swimmer->member->user->notifications->first()->data['title']);
        $this->assertStringContainsString($linked->swimmer->full_name, $linked->swimmer->member->user->notifications->first()->data['message']);
        $this->assertCount(1, $unlinked->swimmer->member->user->notifications);
        $this->assertCount(0, $cancelledBooking->swimmer->member->user->notifications);

        $messages = app(DevInbox::class)->messages();
        $this->assertCount(1, $messages);
        $this->assertSame('555', $messages[0]['chat_id']);
        $this->assertStringContainsString('cancelled', $messages[0]['text']);
        Log::shouldNotHaveReceived('info');
        Log::shouldNotHaveReceived('debug');
    }

    public function test_a_member_with_two_booked_swimmers_gets_one_notification(): void
    {
        $session = $this->sessionOn(today()->addDay());
        $first = Booking::factory()->for($session)->create();
        $sibling = $first->swimmer->member->swimmers()->make(['full_name' => 'Sibling', 'date_of_birth' => '2017-01-01'])
            ->forceFill(['skill_level_id' => $first->swimmer->skill_level_id]);
        $sibling->save();
        Booking::factory()->for($session)->create(['swimmer_id' => $sibling->id, 'enrolment_id' => $first->enrolment_id]);

        $this->asAdmin()->post(route('admin.sessions.cancel', $session));

        $notifications = $first->swimmer->member->user->notifications;
        $this->assertCount(1, $notifications);
        $this->assertStringContainsString('Sibling', $notifications->first()->data['message']);
    }

    public function test_a_cancelled_session_cannot_be_cancelled_again(): void
    {
        $session = $this->sessionOn(today()->addDay());
        $session->forceFill(['status' => ClassSessionStatus::Cancelled])->save();

        $this->asAdmin()->post(route('admin.sessions.cancel', $session))->assertForbidden();
    }

    public function test_cancel_asks_for_confirmation_and_holidays_are_marked(): void
    {
        $session = $this->sessionOn(today()->addDay());
        PublicHoliday::factory()->create(['holiday_date' => today()->addDay()->toDateString(), 'name' => 'Hari Test']);

        $html = $this->asAdmin()->get(route('admin.sessions.index'))->getContent();

        $this->assertMatchesRegularExpression('#data-confirm-dialog.*?Cancel this session\?.*?action="'.preg_quote(route('admin.sessions.cancel', $session), '#').'"#s', $html);
        $this->assertMatchesRegularExpression('#data-session="'.$session->id.'".*?Public holiday: Hari Test#s', $html);
    }

    public function test_the_sidebar_item_is_a_link_now(): void
    {
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('admin/sessions'), '#').'"\s+aria-current="page"#', $this->asAdmin()->get(route('admin.sessions.index'))->getContent());
    }

    private function sessionOn($date): ClassSession
    {
        return ClassSession::factory()->create(['session_date' => $date->toDateString(), 'start_time' => '16:00:00', 'end_time' => '17:00:00']);
    }

    private function asAdmin(): static
    {
        return $this->actingAs(User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create());
    }
}
