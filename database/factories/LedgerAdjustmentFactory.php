<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Identity\BankRole;
use App\Models\Bank;
use App\Models\LedgerAdjustment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An adjustment proposed in a bank's book by its collection officer.
 *
 * @extends Factory<LedgerAdjustment>
 */
class LedgerAdjustmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_type' => 'bank',
            'book_id' => Bank::factory(),
            'reference' => 'DED-2026-11-C',
            'requested_by_id' => fn (array $attributes): int => User::factory()
                ->withRole(BankRole::CollectionOfficer, Bank::query()->whereKey($attributes['book_id'])->firstOrFail())
                ->create()->id,
        ];
    }
}
