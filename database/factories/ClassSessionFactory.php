<?php

namespace Database\Factories;

use App\Enums\ClassSessionStatus;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\Pool;
use App\Models\SkillLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSession>
 */
class ClassSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hour = fake()->numberBetween(8, 18);

        return [
            'instructor_id' => Instructor::factory(),
            'pool_id' => Pool::factory(),
            'skill_level_id' => SkillLevel::factory(),
            'created_by' => fn () => AdminFactory::existingOrNewId(),
            'session_date' => fake()->dateTimeBetween('now', '+2 weeks')->format('Y-m-d'),
            'start_time' => sprintf('%02d:00:00', $hour),
            'end_time' => sprintf('%02d:00:00', $hour + 1),
            'capacity' => fake()->numberBetween(4, 8),
            'status' => ClassSessionStatus::Scheduled,
        ];
    }
}
