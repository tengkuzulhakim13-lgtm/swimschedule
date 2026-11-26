<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * C5: class sessions with the conflict-check indexes from architecture.md.
 * The database also refuses a session whose end time is not after its start time:
 * a CHECK constraint on MySQL, and triggers on SQLite (used by the tests), which
 * cannot add a CHECK constraint to an existing table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained();
            $table->foreignId('pool_id')->constrained();
            $table->foreignId('skill_level_id')->constrained();
            $table->foreignId('created_by')->constrained('admins');
            $table->date('session_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('capacity');
            $table->enum('status', ['scheduled', 'cancelled', 'completed']);
            $table->timestamps();

            $table->index(['instructor_id', 'session_date', 'start_time'], 'class_sessions_instructor_conflict_index');
            $table->index(['pool_id', 'session_date', 'start_time'], 'class_sessions_pool_conflict_index');
        });

        if (DB::getDriverName() === 'sqlite') {
            foreach (['INSERT', 'UPDATE'] as $event) {
                DB::statement(sprintf(
                    "CREATE TRIGGER class_sessions_end_after_start_%s BEFORE %s ON class_sessions
                     WHEN NEW.end_time <= NEW.start_time
                     BEGIN SELECT RAISE(ABORT, 'class_sessions: end_time must be after start_time'); END",
                    strtolower($event),
                    $event,
                ));
            }
        } else {
            DB::statement('ALTER TABLE class_sessions ADD CONSTRAINT class_sessions_end_after_start CHECK (end_time > start_time)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('class_sessions');
    }
};
