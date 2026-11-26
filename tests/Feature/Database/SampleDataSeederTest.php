<?php

namespace Tests\Feature\Database;

use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\TestResult;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Instructor;
use App\Models\Member;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** C10: the fresh migrate-and-seed fills every table with consistent sample data. */
class SampleDataSeederTest extends TestCase
{
    use RefreshDatabase;

    private const FRAMEWORK_TABLES = ['migrations', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config([
            'swimschedule.admin.username' => 'admin',
            'swimschedule.admin.email' => 'admin@example.test',
            'swimschedule.admin.password' => 'test-admin-password',
            'swimschedule.sample_password' => 'test-sample-password',
        ]);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_application_table_has_rows(): void
    {
        $tables = collect(Schema::getTables())->pluck('name')
            ->reject(fn ($name) => str_starts_with($name, 'sqlite_') || in_array($name, self::FRAMEWORK_TABLES, true));

        $this->assertCount(24, $tables);
        foreach ($tables as $table) {
            $this->assertGreaterThan(0, DB::table($table)->count(), "Table [{$table}] has no sample rows.");
        }
    }

    public function test_every_role_has_sample_notifications_with_a_title_and_unread_rows(): void
    {
        foreach ([Role::Admin, Role::Instructor, Role::Member] as $role) {
            $notifications = DB::table('notifications')
                ->whereIn('notifiable_id', User::where('role', $role)->pluck('id'))
                ->get();

            $this->assertNotEmpty($notifications, "No sample notifications for [{$role->value}].");
            $this->assertTrue($notifications->contains(fn ($row) => $row->read_at === null), "No unread sample notification for [{$role->value}].");
            $this->assertTrue($notifications->every(fn ($row) => filled(json_decode($row->data, true)['title'] ?? null)));
        }
    }

    public function test_accounts_reference_data_and_people(): void
    {
        $this->assertSame(1, User::where('role', Role::Admin)->count());
        $this->assertSame(0, User::whereNotNull('telegram_chat_id')->count(), 'Sample accounts must not be linked to Telegram.');

        $packages = Package::all();
        $this->assertCount(3, $packages);
        $this->assertSame([10], $packages->pluck('total_classes')->unique()->values()->all());
        $this->assertCount(3, $packages->pluck('skill_level_id')->unique());

        $instructors = Instructor::withCount(['certifications', 'availabilities'])->get();
        $this->assertCount(3, $instructors);
        $this->assertTrue($instructors->every(fn ($i) => $i->certifications_count > 0 && $i->availabilities_count > 0));

        $members = Member::withCount('swimmers')->get();
        $this->assertCount(5, $members);
        $this->assertTrue($members->every(fn ($m) => $m->swimmers_count >= 1 && $m->swimmers_count <= 2));

        User::where('role', '!=', Role::Admin)->get()->each(
            fn (User $user) => $this->assertTrue(Hash::check('test-sample-password', $user->password), "{$user->username} has the wrong password.")
        );
    }

    public function test_twenty_upcoming_sessions_without_overlaps_or_overbooking(): void
    {
        $upcoming = ClassSession::where('session_date', '>', today()->toDateString())->get();
        $this->assertCount(20, $upcoming);
        $this->assertTrue($upcoming->every(fn ($s) => $s->session_date->lte(today()->addDays(14))));

        $sessions = ClassSession::withCount(['bookings' => fn ($q) => $q->where('status', '!=', BookingStatus::Cancelled)])->get();
        foreach ($sessions as $session) {
            $this->assertLessThanOrEqual($session->capacity, $session->bookings_count, "Session {$session->id} is overbooked.");

            foreach ($sessions as $other) {
                $overlaps = $other->id !== $session->id
                    && $other->session_date->equalTo($session->session_date)
                    && $other->start_time < $session->end_time && $session->start_time < $other->end_time;

                $this->assertFalse($overlaps && $other->instructor_id === $session->instructor_id, "Instructor double-booked: sessions {$session->id} and {$other->id}.");
                $this->assertFalse($overlaps && $other->pool_id === $session->pool_id, "Pool double-booked: sessions {$session->id} and {$other->id}.");
            }
        }

        $this->assertTrue($sessions->contains(fn ($s) => $s->bookings_count === $s->capacity && $s->waitlistEntries()->count() === 2), 'One full session should have two swimmers waiting.');
    }

    public function test_one_payment_per_enrolment_in_every_status(): void
    {
        $this->assertSame(Enrolment::count(), Payment::count());
        $this->assertEqualsCanonicalizing(
            array_column(PaymentStatus::cases(), 'value'),
            Payment::pluck('status')->map->value->unique()->values()->all(),
        );

        $pending = Payment::where('status', PaymentStatus::PendingVerification)->sole();
        $this->assertNotNull($pending->proof_uploaded_at);
        Storage::disk('local')->assertExists($pending->proof_path);
        $this->assertTrue(Payment::with('enrolment.package')->get()->every(fn ($p) => $p->amount === $p->enrolment->package->fee));
    }

    public function test_the_finished_enrolment_has_ten_attended_classes_a_passed_test_and_a_certificate(): void
    {
        $enrolment = Enrolment::where('status', EnrolmentStatus::Completed)->with(['bookings.classSession', 'certificate', 'swimmer', 'package.skillLevel', 'payment'])->sole();
        $bookings = $enrolment->bookings->sortBy('classSession.session_date')->values();

        $this->assertCount(10, $bookings);
        $this->assertTrue($bookings->every(fn ($b) => $b->attendance_status === AttendanceStatus::Present && $b->classSession->session_date->isPast()));
        $this->assertSame(TestResult::Passed, $bookings->last()->test_result);
        $this->assertSame(1, $bookings->whereNotNull('test_result')->count());
        $this->assertSame(PaymentStatus::Paid, $enrolment->payment->status);
        $this->assertNotNull($enrolment->completed_at);

        $certificate = $enrolment->certificate;
        $this->assertSame($enrolment->swimmer->full_name, $certificate->swimmer_name);
        $this->assertSame($enrolment->package->skillLevel->name, $certificate->level_name);
        $this->assertSame($enrolment->package->name, $certificate->package_name);
        $this->assertSame($bookings->last()->classSession->session_date->toDateString(), $certificate->issued_on->toDateString());
        $this->assertSame(Role::Instructor, $certificate->issuer->role);
    }
}
