<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Billing\FinanceExportType;
use App\Enums\Identity\MerchantRole;
use App\Models\FinanceExport;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A recorded invoices export of a store's owner for November 2026 (the file itself is not written).
 *
 * @extends Factory<FinanceExport>
 */
class FinanceExportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'organization_type' => 'merchant',
            'organization_id' => fn (array $attributes): int => (int) $attributes['merchant_id'],
            'requested_by_id' => fn (array $attributes): int => User::factory()->withRole(MerchantRole::Owner, Merchant::query()->whereKey($attributes['merchant_id'])->firstOrFail())->create()->id,
            'type' => FinanceExportType::Invoices,
            'period_from' => '2026-11-01',
            'period_until' => '2026-11-30',
            'file_path' => fn (): string => 'finance-exports/'.str()->ulid()->toBase32().'.xlsx',
            'file_name' => 'tayser-invoices-20261101-20261130.xlsx',
        ];
    }
}
