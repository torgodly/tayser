<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A single debit line; pair it with a credit of the same amount for a balanced entry.
 *
 * @extends Factory<JournalLine>
 */
class JournalLineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'journal_entry_id' => JournalEntry::factory(),
            'ledger_account_id' => LedgerAccount::factory(),
            'debit_amount' => 375_000,
            'credit_amount' => 0,
        ];
    }

    public function credit(int $dirham): static
    {
        return $this->state(['debit_amount' => 0, 'credit_amount' => $dirham]);
    }

    public function debit(int $dirham): static
    {
        return $this->state(['debit_amount' => $dirham, 'credit_amount' => 0]);
    }
}
