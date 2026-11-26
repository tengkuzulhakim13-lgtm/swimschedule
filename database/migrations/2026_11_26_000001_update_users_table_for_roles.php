<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C1: users table as in architecture.md (username, phone, Telegram link, role, status; no name).
 * Columns are added nullable first and then made required, because SQLite cannot add a
 * NOT NULL column without a default to an existing table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->after('id');
            $table->string('phone')->nullable()->after('password');
            $table->string('telegram_chat_id')->nullable()->after('phone');
            $table->timestamp('telegram_linked_at')->nullable()->after('telegram_chat_id');
            $table->enum('role', ['admin', 'instructor', 'member'])->nullable()->after('telegram_linked_at');
            $table->enum('status', ['pending', 'active', 'inactive'])->nullable()->after('role');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('name');
            $table->string('username')->nullable(false)->change();
            $table->enum('role', ['admin', 'instructor', 'member'])->nullable(false)->change();
            $table->enum('status', ['pending', 'active', 'inactive'])->nullable(false)->change();
            $table->unique('username');
            $table->unique('telegram_chat_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropUnique(['telegram_chat_id']);
            $table->dropColumn(['username', 'phone', 'telegram_chat_id', 'telegram_linked_at', 'role', 'status']);
            $table->string('name')->default('')->after('id');
        });
    }
};
