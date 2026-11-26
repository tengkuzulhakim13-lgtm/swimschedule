<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Enrolment;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * An unpaid bank transfer for the enrolment's package fee.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrolment_id' => Enrolment::factory(),
            'amount' => '150.00',
            'method' => 'bank_transfer',
            'status' => PaymentStatus::Unpaid,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => ['status' => PaymentStatus::Paid, 'paid_at' => now()]);
    }
}
