<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Swimmer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * A confirmed booking; the enrolment belongs to the same swimmer.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'swimmer_id' => Swimmer::factory(),
            'class_session_id' => ClassSession::factory(),
            'enrolment_id' => fn (array $attributes) => Enrolment::factory()->create(['swimmer_id' => $attributes['swimmer_id']]),
            'status' => BookingStatus::Confirmed,
            'attendance_status' => null,
            'progress_remark' => null,
            'test_result' => null,
            'booked_at' => now(),
        ];
    }
}
