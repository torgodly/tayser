<?php

declare(strict_types=1);

namespace App\Exceptions\Ledger;

use App\Exceptions\DomainRefusal;

/**
 * An account of the entry does not belong to this book's chart.
 */
final class AccountNotInBook extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('ledger.errors.account_not_in_book');
    }
}
