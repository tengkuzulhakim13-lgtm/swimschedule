<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** F1: the dashboard numbers and today's classes come from the database (seeded sample data). */
class AdminDashboardTest extends TestCase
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

    public function test_the_four_numbers_equal_counts_from_the_seeded_data(): void
    {
        $weekStart = today()->startOfWeek();
        $weekEnd = today()->endOfWeek();
        $expected = [
            'Active instructors' => Instructor::where('status', 'active')->whereHas('user', fn ($q) => $q->where('status', 'active'))->count(),
            'Classes today' => ClassSession::whereDate('session_date', today())->where('status', '!=', ClassSessionStatus::Cancelled)->count(),
            'Bookings this week' => Booking::where('status', '!=', BookingStatus::Cancelled)
                ->whereHas('classSession', fn ($q) => $q->whereDate('session_date', '>=', $weekStart)->whereDate('session_date', '<=', $weekEnd))->count(),
            'Pending payments' => Payment::where('status', PaymentStatus::PendingVerification)->count(),
        ];

        $this->assertSame(3, $expected['Active instructors']);
        $this->assertSame(3, $expected['Classes today'], 'The sample data has three sessions today.');
        $this->assertGreaterThan(0, $expected['Bookings this week']);
        $this->assertSame(1, $expected['Pending payments']);

        $html = $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()->getContent();

        foreach ($expected as $label => $value) {
            $this->assertMatchesRegularExpression('#>'.preg_quote($label, '#').'</p>\s*<p[^>]*>'.$value.'</p>#', $html, "{$label} should be {$value}.");
        }
    }

    public function test_cancelled_bookings_and_cancelled_sessions_are_not_counted(): void
    {
        $session = ClassSession::whereDate('session_date', today())->first();
        $before = $this->numbers();

        $session->bookings()->first()->forceFill(['status' => BookingStatus::Cancelled])->save();
        $this->assertSame($before['Bookings this week'] - 1, $this->numbers()['Bookings this week']);

        $session->forceFill(['status' => ClassSessionStatus::Cancelled])->save();
        $this->assertSame($before['Classes today'] - 1, $this->numbers()['Classes today']);
    }

    public function test_todays_classes_lists_only_todays_sessions_in_time_order(): void
    {
        $html = $this->actingAs($this->admin())->get(route('admin.dashboard'))->getContent();

        $this->assertMatchesRegularExpression('#7:00 AM - 8:00 AM.*8:00 AM - 9:00 AM.*11:00 AM - 12:00 PM#s', $html);
        $this->assertStringNotContainsString('4:00 PM - 5:00 PM', $html, 'Upcoming sessions are not today.');
        $this->assertStringContainsString('1 / 1', $html);
        $this->assertMatchesRegularExpression('#1 / 1</td>\s*<td[^>]*>\s*<span[^>]*>\s*Full#', $html);
    }

    public function test_the_dashboard_item_is_the_real_admin_page(): void
    {
        $html = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('admin'), '#').'"\s+aria-current="page"#', $html);
    }

    /** @return array<string, int> */
    private function numbers(): array
    {
        $html = $this->actingAs($this->admin())->get(route('admin.dashboard'))->getContent();
        preg_match_all('#>([^<>]+)</p>\s*<p class="mt-1 text-3xl[^>]*>(\d+)</p>#', $html, $matches);

        return array_map('intval', array_combine($matches[1], $matches[2]));
    }

    private function admin(): User
    {
        return User::where('role', Role::Admin)->sole();
    }
}
