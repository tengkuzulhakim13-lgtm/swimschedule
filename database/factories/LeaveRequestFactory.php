<?php

namespace Database\Factories;

use App\Enums\LeaveStatus;
use App\Models\Instructor;
use App\Models\LeaveRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+1 week', '+2 months');

        return [
            'instructor_id' => Instructor::factory(),
            'start_date' => $start->format('Y-m-d'),
            'end_date' => (clone $start)->modify('+'.fake()->numberBetween(0, 3).' days')->format('Y-m-d'),
            'reason' => fake()->optional()->sentence(),
            'status' => LeaveStatus::Pending,
        ];
    }
}
