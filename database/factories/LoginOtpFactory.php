<?php

namespace Database\Factories;

use App\Enums\OtpPurpose;
use App\Models\LoginOtp;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<LoginOtp>
 */
class LoginOtpFactory extends Factory
{
    /**
     * A fresh, unused login code ("123456", hashed).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'purpose' => OtpPurpose::Login,
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->addSeconds(config('swimschedule.otp_expiry_seconds')),
        ];
    }

    public function reset(): static
    {
        return $this->state(fn () => ['purpose' => OtpPurpose::Reset]);
    }
}
