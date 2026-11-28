<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use App\Enums\Ledger\LedgerEventType;
use App\Models\Bank;
use App\Models\JournalEntry;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * A journal entry to post in one book. Posting is idempotent per book, event, source and key:
 * the key tells apart repeated events on one source (e.g. the month of a failed deduction).
 */
final readonly class JournalEntryData
{
    public const string DEFAULT_KEY = 'default';

    /**
     * @param  list<JournalLineData>  $lines
     */
    public function __construct(
        public Merchant|Bank|TayserOrganization $book,
        public LedgerEventType $event,
        public Model $source,
        public array $lines,
        public string $memo,
        public CarbonImmutable $postedAt,
        public string $idempotencyKey = self::DEFAULT_KEY,
        public ?User $postedBy = null,
        public ?JournalEntry $reversalOf = null,
    ) {}

    public function totalDebit(): Lyd
    {
        return Lyd::sum(...array_map(fn (JournalLineData $line): Lyd => $line->debit, $this->lines));
    }

    public function totalCredit(): Lyd
    {
        return Lyd::sum(...array_map(fn (JournalLineData $line): Lyd => $line->credit, $this->lines));
    }

    /**
     * At least two lines, each one-sided and positive, and debits equal to credits.
     */
    public function isBalanced(): bool
    {
        foreach ($this->lines as $line) {
            if (! $line->isValid()) {
                return false;
            }
        }

        return count($this->lines) >= 2 && $this->totalDebit()->equals($this->totalCredit());
    }
}
