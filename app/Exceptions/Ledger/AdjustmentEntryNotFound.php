<?php

declare(strict_types=1);

namespace App\Exceptions\Ledger;

use App\Exceptions\DomainRefusal;

/**
 * The entry an adjustment would reverse is not in its book, or the adjustment also carries lines.
 */
final class AdjustmentEntryNotFound extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('ledger.errors.adjustment_entry_not_found');
    }
}
