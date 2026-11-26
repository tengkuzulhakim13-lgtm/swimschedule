<?php

namespace Database\Factories;

use App\Enums\WaitlistStatus;
use App\Models\ClassSession;
use App\Models\Swimmer;
use App\Models\WaitlistEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WaitlistEntry>
 */
class WaitlistEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'swimmer_id' => Swimmer::factory(),
            'class_session_id' => ClassSession::factory(),
            'position' => 1,
            'status' => WaitlistStatus::Waiting,
        ];
    }
}
