<?php

declare(strict_types=1);

namespace App\Exceptions\Ledger;

use App\Exceptions\DomainRefusal;

/**
 * The entry does not balance: it needs at least two one-sided lines with debits equal to credits.
 */
final class UnbalancedJournalEntry extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('ledger.errors.unbalanced');
    }
}
