<?php

namespace Database\Factories;

use App\Models\Certification;
use App\Models\Instructor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Certification>
 */
class CertificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $issued = fake()->dateTimeBetween('-3 years', '-1 month');

        return [
            'instructor_id' => Instructor::factory(),
            'name' => fake()->randomElement(['Lifeguard', 'First Aid and CPR', 'Swim Coach Level 1', 'Swim Coach Level 2']),
            'issued_date' => $issued,
            'expiry_date' => (clone $issued)->modify('+2 years'),
        ];
    }
}
