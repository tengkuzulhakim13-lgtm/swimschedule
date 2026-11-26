<?php

namespace Database\Factories;

use App\Enums\InstructorStatus;
use App\Models\Instructor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Instructor>
 */
class InstructorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->instructor(),
            'full_name' => fake()->name(),
            'bio' => fake()->sentence(12),
            'status' => InstructorStatus::Active,
        ];
    }
}
