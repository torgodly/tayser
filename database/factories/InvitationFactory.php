<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Identity\MerchantRole;
use App\Models\Invitation;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Pass the plain token with `withToken()` when a test needs to open the link.
 *
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $member = fn (array $attributes): array => [
            'organization_type' => $attributes['organization_type'],
            'organization_id' => $attributes['organization_id'],
        ];

        return [
            'organization_type' => 'merchant',
            'organization_id' => Merchant::factory(),
            'user_id' => fn (array $attributes): int => User::factory()->invited()->create($member($attributes))->id,
            'invited_by_id' => fn (array $attributes): int => User::factory()->create($member($attributes))->id,
            'phone' => fn (array $attributes): string => User::query()->whereKey($attributes['user_id'])->firstOrFail()->phone->formatE164(),
            'role' => MerchantRole::Seller->roleName(),
            'token_hash' => Invitation::hashToken(Str::random(40)),
            'expires_at' => now()->addDays(7),
        ];
    }

    public function withToken(string $token): static
    {
        return $this->state(['token_hash' => Invitation::hashToken($token)]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }

    public function accepted(): static
    {
        return $this->state(['accepted_at' => now()->subDay()]);
    }
}
