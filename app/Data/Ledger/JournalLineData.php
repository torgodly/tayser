<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use App\Enums\Ledger\LedgerAccountCode;
use App\Support\Money\Lyd;
use Illuminate\Database\Eloquent\Model;

/**
 * One line of a journal entry to post: a debit or a credit on an account of the entry's book,
 * optionally naming the party it concerns (customer, merchant, bank, driver).
 */
final readonly class JournalLineData
{
    public function __construct(
        public LedgerAccountCode $account,
        public Lyd $debit,
        public Lyd $credit,
        public ?Model $counterparty = null,
        public ?string $description = null,
    ) {}

    public static function debit(LedgerAccountCode $account, Lyd $amount, ?Model $counterparty = null, ?string $description = null): self
    {
        return new self($account, $amount, Lyd::zero(), $counterparty, $description);
    }

    public static function credit(LedgerAccountCode $account, Lyd $amount, ?Model $counterparty = null, ?string $description = null): self
    {
        return new self($account, Lyd::zero(), $amount, $counterparty, $description);
    }

    /**
     * A debit for a positive difference, a credit for a negative one: how a rounding or cash
     * difference lands on its account.
     */
    public static function signed(LedgerAccountCode $account, Lyd $difference, ?Model $counterparty = null): self
    {
        return $difference->isNegative()
            ? self::credit($account, Lyd::zero()->minus($difference), $counterparty)
            : self::debit($account, $difference, $counterparty);
    }

    /**
     * Exactly one side carries a positive amount.
     */
    public function isValid(): bool
    {
        return ! $this->debit->isNegative() && ! $this->credit->isNegative()
            && $this->debit->isZero() !== $this->credit->isZero();
    }

    public function flipped(): self
    {
        return new self($this->account, $this->credit, $this->debit, $this->counterparty, $this->description);
    }
}
