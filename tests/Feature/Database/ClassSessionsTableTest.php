<?php

namespace Tests\Feature\Database;

use App\Enums\ClassSessionStatus;
use App\Models\Admin;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\Pool;
use App\Models\SkillLevel;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClassSessionsTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_sessions_table_matches_architecture(): void
    {
        $this->assertTrue(Schema::hasColumns('class_sessions', [
            'id', 'instructor_id', 'pool_id', 'skill_level_id', 'created_by', 'session_date',
            'start_time', 'end_time', 'capacity', 'status', 'created_at', 'updated_at',
        ]));
    }

    public function test_the_conflict_check_indexes_exist(): void
    {
        $indexes = collect(Schema::getIndexes('class_sessions'))->pluck('columns', 'name');

        $this->assertSame(['instructor_id', 'session_date', 'start_time'], $indexes['class_sessions_instructor_conflict_index']);
        $this->assertSame(['pool_id', 'session_date', 'start_time'], $indexes['class_sessions_pool_conflict_index']);
    }

    public function test_a_session_belongs_to_an_instructor_pool_skill_level_and_the_admin(): void
    {
        $session = ClassSession::factory()->create()->fresh();

        $this->assertInstanceOf(Instructor::class, $session->instructor);
        $this->assertInstanceOf(Pool::class, $session->pool);
        $this->assertInstanceOf(SkillLevel::class, $session->skillLevel);
        $this->assertInstanceOf(Admin::class, $session->creator);
        $this->assertSame(ClassSessionStatus::Scheduled, $session->status);
        $this->assertTrue($session->instructor->classSessions->first()->is($session));
        $this->assertTrue($session->creator->classSessions->first()->is($session));
    }

    public function test_end_time_must_be_after_start_time_on_insert(): void
    {
        foreach ([['10:00:00', '10:00:00'], ['10:00:00', '09:00:00']] as [$start, $end]) {
            try {
                ClassSession::factory()->create(['start_time' => $start, 'end_time' => $end]);
                $this->fail("A session from {$start} to {$end} was saved.");
            } catch (QueryException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, ClassSession::count());
    }

    public function test_end_time_must_be_after_start_time_on_update(): void
    {
        $session = ClassSession::factory()->create(['start_time' => '10:00:00', 'end_time' => '11:00:00']);

        try {
            $session->update(['end_time' => '09:30:00']);
            $this->fail('A session was updated to end before it starts.');
        } catch (QueryException) {
            $this->assertSame('11:00:00', $session->fresh()->end_time);
        }
    }

    public function test_a_session_needs_an_existing_admin_as_creator(): void
    {
        $this->expectException(QueryException::class);

        ClassSession::factory()->create(['created_by' => 999]);
    }
}
