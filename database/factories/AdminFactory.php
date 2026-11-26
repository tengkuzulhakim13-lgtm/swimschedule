<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Admin>
 */
class AdminFactory extends Factory
{
    /**
     * The profile of the one admin user: reuses the admin account when it exists
     * (there can only ever be one). Other factories reuse the existing profile through
     * existingOrNewId().
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => fn () => User::where('role', Role::Admin)->value('id') ?? User::factory()->admin(),
            'full_name' => fake()->name(),
        ];
    }

    /** The id of the existing admin profile, creating the one admin if there is none yet. */
    public static function existingOrNewId(): int
    {
        return Admin::query()->value('id') ?? Admin::factory()->create()->id;
    }
}
