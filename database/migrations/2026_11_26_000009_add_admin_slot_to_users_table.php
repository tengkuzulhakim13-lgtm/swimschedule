<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C9: database guard for the single admin rule. admin_slot is 1 for the admin and NULL
 * for everyone else; the unique index allows many NULLs but only one 1, so a second
 * admin row is impossible even for queries that skip the application check.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('admin_slot')
                ->nullable()
                ->virtualAs("CASE WHEN role = 'admin' THEN 1 ELSE NULL END");
            $table->unique('admin_slot');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['admin_slot']);
            $table->dropColumn('admin_slot');
        });
    }
};
