<?php

namespace Database\Factories;

use App\Models\Package;
use App\Models\SkillLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Learn to Swim '.fake()->unique()->numberBetween(1, 99999),
            'fee' => fake()->randomElement(['150.00', '200.00', '250.00']),
            'total_classes' => 10,
            'skill_level_id' => SkillLevel::factory(),
        ];
    }
}
