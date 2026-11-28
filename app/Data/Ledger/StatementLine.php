<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use App\Models\JournalLine;
use App\Support\Money\Lyd;

/**
 * A statement row: the journal line (with its entry and source loaded) and the account's balance
 * right after it.
 */
final readonly class StatementLine
{
    public function __construct(
        public JournalLine $line,
        public Lyd $balance,
    ) {}
}
