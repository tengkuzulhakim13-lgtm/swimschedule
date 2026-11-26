<?php

namespace Database\Factories;

use App\Enums\AnnouncementAudience;
use App\Models\Announcement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'admin_id' => fn () => AdminFactory::existingOrNewId(),
            'title' => fake()->sentence(4),
            'message' => fake()->paragraph(),
            'event_date' => fake()->optional()->dateTimeBetween('now', '+1 month')?->format('Y-m-d'),
            'audience' => AnnouncementAudience::All,
        ];
    }
}
