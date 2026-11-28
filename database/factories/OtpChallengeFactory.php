<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Identity\OtpPurpose;
use App\Models\OtpChallenge;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<OtpChallenge>
 */
class OtpChallengeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'phone' => fake()->numerify('+21891#######'),
            'purpose' => OtpPurpose::NewDeviceSignIn,
            'code_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addSeconds(OtpChallenge::TTL_SECONDS),
            'resend_available_at' => now()->addSeconds(OtpChallenge::RESEND_AFTER_SECONDS),
        ];
    }

    public function withCode(string $code): static
    {
        return $this->state(['code_hash' => Hash::make($code)]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subSecond(), 'resend_available_at' => now()->subMinute()]);
    }

    public function exhausted(): static
    {
        return $this->state(['attempts' => OtpChallenge::MAX_ATTEMPTS]);
    }

    public function consumed(): static
    {
        return $this->state(['consumed_at' => now()]);
    }
}
