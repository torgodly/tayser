<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TrustedDevice>
 */
class TrustedDeviceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'fingerprint_hash' => TrustedDevice::hashToken(Str::random(40)),
            'name' => 'Chrome on Windows',
            'ip_address' => fake()->ipv4(),
            'first_seen_at' => now()->subWeek(),
            'last_seen_at' => now()->subDay(),
            'expires_at' => now()->addDays(TrustedDevice::LIFETIME_DAYS - 7),
        ];
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }

    public function withToken(string $token): static
    {
        return $this->state(['fingerprint_hash' => TrustedDevice::hashToken($token)]);
    }
}
