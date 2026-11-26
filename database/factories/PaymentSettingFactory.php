<?php

namespace Database\Factories;

use App\Models\PaymentSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentSetting>
 */
class PaymentSettingFactory extends Factory
{
    /**
     * Placeholder bank details (never real ones).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_name' => 'SwimSchedule Club',
            'bank_name' => 'Example Bank',
            'account_number' => fake()->numerify('############'),
            'qr_image_path' => null,
            'instructions' => 'Use your payment reference as the transfer reference.',
        ];
    }
}
