<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Swimmer>
 */
class SwimmerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'skill_level_id' => SkillLevel::factory(),
            'full_name' => fake()->name(),
            'date_of_birth' => fake()->dateTimeBetween('-14 years', '-5 years')->format('Y-m-d'),
        ];
    }
}
