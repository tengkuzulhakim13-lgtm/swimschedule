<?php

namespace Tests\Feature\Database;

use App\Enums\LeaveStatus;
use App\Models\Availability;
use App\Models\Certification;
use App\Models\Instructor;
use App\Models\LeaveRequest;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InstructorTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_instructor_tables_match_architecture(): void
    {
        $this->assertTrue(Schema::hasColumns('certifications', ['id', 'instructor_id', 'name', 'issued_date', 'expiry_date', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('availabilities', ['id', 'instructor_id', 'available_date', 'start_time', 'end_time', 'quota', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('leave_requests', ['id', 'instructor_id', 'start_date', 'end_date', 'reason', 'status', 'created_at', 'updated_at']));
    }

    public function test_an_instructor_has_many_of_each_and_the_models_load_them(): void
    {
        $instructor = Instructor::factory()
            ->has(Certification::factory()->count(2))
            ->has(Availability::factory()->count(2))
            ->has(LeaveRequest::factory()->count(2))
            ->create();
        Instructor::factory()->has(Availability::factory())->create(); // someone else's rows

        $loaded = Instructor::with(['certifications', 'availabilities', 'leaveRequests'])->find($instructor->id);

        foreach (['certifications', 'availabilities', 'leaveRequests'] as $relation) {
            $this->assertTrue($loaded->relationLoaded($relation));
            $this->assertCount(2, $loaded->{$relation}, "Instructor should have 2 {$relation}.");
            $this->assertTrue($loaded->{$relation}->first()->instructor->is($instructor));
        }
    }

    public function test_dates_and_status_are_cast(): void
    {
        $leave = LeaveRequest::factory()->create()->fresh();
        $certification = Certification::factory()->create()->fresh();

        $this->assertSame(LeaveStatus::Pending, $leave->status);
        $this->assertInstanceOf(Carbon::class, $leave->start_date);
        $this->assertInstanceOf(Carbon::class, $certification->expiry_date);
    }

    public function test_an_unknown_leave_status_is_rejected(): void
    {
        $instructor = Instructor::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('leave_requests')->insert([
            'instructor_id' => $instructor->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-02', 'status' => 'maybe',
        ]);
    }

    public function test_rows_are_removed_with_their_instructor(): void
    {
        $instructor = Instructor::factory()->has(Certification::factory())->has(LeaveRequest::factory())->create();

        $instructor->delete();

        $this->assertSame(0, Certification::count());
        $this->assertSame(0, LeaveRequest::count());
    }
}
