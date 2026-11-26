<?php

namespace Database\Factories;

use App\Models\SkillLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SkillLevel>
 */
class SkillLevelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Beginner', 'Intermediate', 'Advanced']).' '.fake()->unique()->numberBetween(1, 99999),
            'description' => fake()->sentence(),
        ];
    }
}
