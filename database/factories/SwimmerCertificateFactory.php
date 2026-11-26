<?php

namespace Database\Factories;

use App\Models\Enrolment;
use App\Models\SwimmerCertificate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SwimmerCertificate>
 */
class SwimmerCertificateFactory extends Factory
{
    /**
     * A certificate for a completed enrolment, with the names copied from it.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrolment_id' => Enrolment::factory()->completed(),
            'swimmer_id' => fn (array $attributes) => Enrolment::find($attributes['enrolment_id'])->swimmer_id,
            'swimmer_name' => fn (array $attributes) => Enrolment::find($attributes['enrolment_id'])->swimmer->full_name,
            'level_name' => fn (array $attributes) => Enrolment::find($attributes['enrolment_id'])->package->skillLevel->name,
            'package_name' => fn (array $attributes) => Enrolment::find($attributes['enrolment_id'])->package->name,
            'issued_on' => now()->toDateString(),
            'issued_by' => null,
        ];
    }
}
