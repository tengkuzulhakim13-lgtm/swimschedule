<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** C3: skill levels, pools and packages (a course of 10 classes at one skill level, paid once). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skill_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('pools', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('lane_count');
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('fee', 8, 2);
            $table->unsignedInteger('total_classes')->default(10);
            $table->foreignId('skill_level_id')->constrained(); // the difficulty shown on the certificate
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
        Schema::dropIfExists('pools');
        Schema::dropIfExists('skill_levels');
    }
};
