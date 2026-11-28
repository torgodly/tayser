<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\ApprovalType;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Identity\TayserRole;
use App\Models\ApprovalRequest;
use App\Models\TayserOrganization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Defaults to a pending cash-switch change requested by Tayser operations.
 *
 * @extends Factory<ApprovalRequest>
 */
class ApprovalRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_type' => 'tayser',
            'organization_id' => fn (): int => TayserOrganization::query()->first()->id ?? TayserOrganization::factory()->create()->id,
            'approver_organization_type' => fn (array $attributes): string => $attributes['organization_type'],
            'approver_organization_id' => fn (array $attributes): int => $attributes['organization_id'],
            'type' => ApprovalType::CashSwitchChange,
            'payload' => ['mode' => CashPurchaseMode::All->value],
            'current_values' => ['mode' => CashPurchaseMode::Off->value],
            'requested_by_id' => fn (array $attributes): int => User::factory()
                ->withRole(TayserRole::Operations, TayserOrganization::query()->whereKey($attributes['organization_id'])->firstOrFail())
                ->create()->id,
            'reason' => 'Open cash purchases for the holiday season',
            'status' => ApprovalStatus::Pending,
            'expires_at' => now()->addDays(7),
        ];
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }

    public function approved(): static
    {
        return $this->state(['status' => ApprovalStatus::Approved, 'decided_at' => now()]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => ApprovalStatus::Rejected, 'decided_at' => now(), 'decision_note' => 'Not now']);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => ApprovalStatus::Cancelled, 'decided_at' => now()]);
    }
}
