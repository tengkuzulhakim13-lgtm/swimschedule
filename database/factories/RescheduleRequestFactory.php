<?php

namespace Database\Factories;

use App\Enums\RescheduleStatus;
use App\Models\Booking;
use App\Models\RescheduleRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RescheduleRequest>
 */
class RescheduleRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'requested_date' => fake()->dateTimeBetween('+2 days', '+3 weeks')->format('Y-m-d'),
            'requested_time' => sprintf('%02d:00:00', fake()->numberBetween(8, 18)),
            'status' => RescheduleStatus::Pending,
        ];
    }
}
