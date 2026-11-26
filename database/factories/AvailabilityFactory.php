<?php

namespace Database\Factories;

use App\Models\Availability;
use App\Models\Instructor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Availability>
 */
class AvailabilityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hour = fake()->numberBetween(8, 18);

        return [
            'instructor_id' => Instructor::factory(),
            'available_date' => fake()->dateTimeBetween('now', '+3 weeks')->format('Y-m-d'),
            'start_time' => sprintf('%02d:00:00', $hour),
            'end_time' => sprintf('%02d:00:00', $hour + 1),
            'quota' => fake()->numberBetween(1, 6),
        ];
    }
}
