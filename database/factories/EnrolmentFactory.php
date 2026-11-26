<?php

namespace Database\Factories;

use App\Enums\EnrolmentStatus;
use App\Models\Enrolment;
use App\Models\Package;
use App\Models\Swimmer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrolment>
 */
class EnrolmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'swimmer_id' => Swimmer::factory(),
            'package_id' => Package::factory(),
            'status' => EnrolmentStatus::Active,
            'completed_at' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => EnrolmentStatus::Completed, 'completed_at' => now()]);
    }
}
