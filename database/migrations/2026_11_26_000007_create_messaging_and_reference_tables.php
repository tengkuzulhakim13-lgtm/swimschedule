<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C7: announcements, login OTP codes (login and password reset), Telegram link tokens,
 * the one-row payment settings and the club's public holidays. Laravel's notifications
 * table has its own migration (000008). Codes and tokens are stored hashed only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained();
            $table->string('title');
            $table->text('message');
            $table->date('event_date')->nullable();
            $table->enum('audience', ['all', 'instructors', 'members']);
            $table->timestamps();
        });

        Schema::create('login_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('purpose', ['login', 'reset'])->default('login');
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('telegram_link_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash')->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        // Exactly one row (seeded in C10, edited only by the admin in F17).
        Schema::create('payment_settings', function (Blueprint $table) {
            $table->id();
            $table->string('account_name');
            $table->string('bank_name');
            $table->string('account_number');
            $table->string('qr_image_path')->nullable(); // public disk
            $table->text('instructions')->nullable();
            $table->timestamps();
        });

        // Only holidays that apply to the club's state (SGR); pages read this table, never the API.
        Schema::create('public_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date');
            $table->string('name');
            $table->boolean('is_subject_to_change');
            $table->timestamps();

            $table->unique(['holiday_date', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_holidays');
        Schema::dropIfExists('payment_settings');
        Schema::dropIfExists('telegram_link_tokens');
        Schema::dropIfExists('login_otps');
        Schema::dropIfExists('announcements');
    }
};
