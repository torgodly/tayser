<?php

declare(strict_types=1);

namespace App\Enums\Ledger;

/**
 * The five classes of ledger account (docs/domain.md §6). Assets and expenses grow on the debit
 * side; liabilities, equity and revenue grow on the credit side.
 */
enum LedgerAccountType: string
{
    case Asset = 'asset';
    case Liability = 'liability';
    case Equity = 'equity';
    case Revenue = 'revenue';
    case Expense = 'expense';

    public function isDebitNormal(): bool
    {
        return $this === self::Asset || $this === self::Expense;
    }

    public function label(): string
    {
        return __("ledger.account_types.{$this->value}");
    }
}
