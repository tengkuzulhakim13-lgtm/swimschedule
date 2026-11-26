<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C6: swimmers, enrolments (a swimmer on a package), bookings, waitlist entries,
 * payments (one per enrolment), reschedule requests and swimmer certificates.
 * Foreign keys restrict deletes so booking, payment and certificate history cannot disappear.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('swimmers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained(); // owner; all access is scoped by this
            $table->foreignId('skill_level_id')->constrained();
            $table->string('full_name');
            $table->date('date_of_birth');
            $table->timestamps();
        });

        Schema::create('enrolments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('swimmer_id')->constrained();
            $table->foreignId('package_id')->constrained();
            $table->enum('status', ['active', 'completed', 'cancelled']);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('swimmer_id')->constrained();
            $table->foreignId('class_session_id')->constrained();
            $table->foreignId('enrolment_id')->constrained();
            $table->enum('status', ['pending', 'confirmed', 'cancelled']);
            $table->enum('attendance_status', ['present', 'absent'])->nullable();
            $table->text('progress_remark')->nullable();
            $table->enum('test_result', ['passed', 'not_passed'])->nullable();
            $table->timestamp('booked_at');
            $table->timestamps();

            $table->unique(['swimmer_id', 'class_session_id']);
        });

        Schema::create('waitlist_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('swimmer_id')->constrained();
            $table->foreignId('class_session_id')->constrained();
            $table->unsignedInteger('position');
            $table->enum('status', ['waiting', 'offered', 'removed']);
            $table->timestamps();

            $table->unique(['swimmer_id', 'class_session_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrolment_id')->unique()->constrained(); // one payment for the whole package
            $table->decimal('amount', 8, 2);
            $table->string('method')->nullable();
            $table->enum('status', ['unpaid', 'pay_later', 'pending_verification', 'paid']);
            $table->timestamp('paid_at')->nullable();
            $table->string('proof_path')->nullable();
            $table->timestamp('proof_uploaded_at')->nullable();
            $table->string('admin_note')->nullable();
            $table->timestamps();
        });

        Schema::create('reschedule_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained();
            $table->date('requested_date');
            $table->time('requested_time');
            $table->enum('status', ['pending', 'approved', 'rejected']);
            $table->timestamps();
        });

        Schema::create('swimmer_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrolment_id')->unique()->constrained(); // one certificate per enrolment
            $table->foreignId('swimmer_id')->constrained();
            $table->string('swimmer_name');
            $table->string('level_name');
            $table->string('package_name');
            $table->date('issued_on');
            $table->foreignId('issued_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('swimmer_certificates');
        Schema::dropIfExists('reschedule_requests');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('waitlist_entries');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('enrolments');
        Schema::dropIfExists('swimmers');
    }
};
