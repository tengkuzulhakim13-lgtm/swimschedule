<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The exact class a member asked to move to (H7). Date and time alone can match two classes
 * at the same level (different pools), so approval (F12) uses this id when it is set; rows
 * from before this change keep NULL and are still matched by level, date and time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reschedule_requests', function (Blueprint $table) {
            $table->foreignId('requested_session_id')->nullable()->after('booking_id')->constrained('class_sessions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reschedule_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('requested_session_id');
        });
    }
};
