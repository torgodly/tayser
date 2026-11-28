<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Ledger\LedgerEventType;
use App\Models\JournalEntry;
use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bare entry header in a merchant's book, sourced from the merchant itself. Real postings go
 * through PostJournalEntry, which also writes the balanced lines.
 *
 * @extends Factory<JournalEntry>
 */
class JournalEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_type' => 'merchant',
            'book_id' => Merchant::factory(),
            'event_type' => LedgerEventType::ManualAdjustment,
            'source_type' => fn (array $attributes): string => $attributes['book_type'],
            'source_id' => fn (array $attributes): int => $attributes['book_id'],
            'idempotency_key' => fn (): string => fake()->unique()->uuid(),
            'memo' => 'قيد تجريبي',
            'posted_at' => now(),
        ];
    }
}
