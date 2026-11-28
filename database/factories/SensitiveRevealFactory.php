<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Governance\SensitiveField;
use App\Models\SensitiveReveal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SensitiveReveal>
 */
class SensitiveRevealFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'subject_type' => 'user',
            'subject_id' => User::factory(),
            'field' => SensitiveField::NationalId,
            'reason' => 'Customer called about a deduction',
            'expires_at' => now()->addSeconds(SensitiveReveal::LIFETIME_SECONDS),
        ];
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subSecond()]);
    }
}
