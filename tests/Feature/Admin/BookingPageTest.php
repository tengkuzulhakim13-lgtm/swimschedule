<?php

namespace Tests\Feature\Admin;

use App\Enums\RescheduleStatus;
use App\Enums\Role;
use App\Enums\WaitlistStatus;
use App\Models\Booking;
use App\Models\RescheduleRequest;
use App\Models\User;
use App\Models\WaitlistEntry;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** F11: the Bookings page shows one of three tables (all bookings, reschedule requests, waitlist). */
class BookingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        config(['swimschedule.sample_password' => 'test-sample-password']);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_the_all_tab_shows_only_bookings(): void
    {
        $html = $this->page()->assertOk()->getContent();

        $this->assertStringContainsString('data-table="all"', $html);
        $this->assertStringNotContainsString('data-table="reschedule"', $html);
        $this->assertStringNotContainsString('data-table="waitlist"', $html);
        $this->assertSame(min(Booking::count(), 20), substr_count($html, 'data-booking='));
        $this->assertStringNotContainsString('data-reschedule=', $html);
        $this->assertStringNotContainsString('data-waitlist=', $html);
    }

    public function test_the_reschedule_tab_shows_only_reschedule_requests(): void
    {
        $html = $this->page(['tab' => 'reschedule'])->getContent();

        $this->assertStringContainsString('data-table="reschedule"', $html);
        $this->assertSame(RescheduleRequest::count(), substr_count($html, 'data-reschedule='));
        $this->assertStringNotContainsString('data-booking=', $html);
        $this->assertStringNotContainsString('data-waitlist=', $html);
        $this->assertStringContainsString('Tan Mei Xin', $html);
    }

    public function test_the_waitlist_tab_shows_only_waiting_swimmers(): void
    {
        WaitlistEntry::first()->forceFill(['status' => WaitlistStatus::Removed])->save();

        $html = $this->page(['tab' => 'waitlist'])->getContent();

        $this->assertStringContainsString('data-table="waitlist"', $html);
        $this->assertSame(WaitlistEntry::where('status', '!=', WaitlistStatus::Removed)->count(), substr_count($html, 'data-waitlist='));
        $this->assertStringNotContainsString('data-booking=', $html);
        $this->assertStringNotContainsString('data-reschedule=', $html);
    }

    public function test_the_chips_show_the_counts_and_mark_the_open_tab(): void
    {
        $html = $this->page(['tab' => 'reschedule'])->getContent();

        $this->assertMatchesRegularExpression('#data-tab="all"[^>]*>\s*All bookings \('.Booking::count().'\)#', $html);
        $this->assertMatchesRegularExpression('#aria-current="true"[^>]*data-tab="reschedule"#', $html);
        $this->page(['tab' => 'payments'])->assertSessionHasErrors('tab');
    }

    public function test_a_booking_row_shows_swimmer_member_package_class_slot_and_status(): void
    {
        $html = $this->page()->getContent();
        preg_match('#data-booking="(\d+)".*?</tr>#s', $html, $row);
        $booking = Booking::with(['swimmer.member', 'enrolment.package', 'classSession.skillLevel'])->findOrFail($row[1]);
        $this->assertSame(
            Booking::join('class_sessions', 'class_sessions.id', '=', 'bookings.class_session_id')->max('class_sessions.session_date'),
            Booking::join('class_sessions', 'class_sessions.id', '=', 'bookings.class_session_id')->where('bookings.id', $booking->id)->value('class_sessions.session_date'),
            'The newest class comes first.'
        );

        foreach ([$booking->swimmer->full_name, $booking->swimmer->member->full_name, $booking->enrolment->package->name, $booking->classSession->skillLevel->name, $booking->classSession->session_date->format('D j M'), ucfirst($booking->status->value)] as $text) {
            $this->assertStringContainsString(e($text), $row[0]);
        }
    }

    public function test_relations_are_eager_loaded(): void
    {
        foreach (['all', 'reschedule', 'waitlist'] as $tab) {
            $few = $this->queriesFor($tab);
            RescheduleRequest::factory()->count(3)->create()->each(fn ($r) => $r->forceFill(['status' => RescheduleStatus::Pending])->save());
            WaitlistEntry::factory()->count(3)->create();

            $this->assertSame($few, $this->queriesFor($tab), "The {$tab} tab runs more queries with more rows (N+1).");
        }
    }

    public function test_the_sidebar_item_is_a_link_now(): void
    {
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('admin/bookings'), '#').'"\s+aria-current="page"#', $this->page()->getContent());
    }

    private function queriesFor(string $tab): int
    {
        $admin = User::where('role', Role::Admin)->sole();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('admin.bookings.index', ['tab' => $tab]));
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    private function page(array $query = [])
    {
        return $this->actingAs(User::where('role', Role::Admin)->sole())->get(route('admin.bookings.index', $query));
    }
}
