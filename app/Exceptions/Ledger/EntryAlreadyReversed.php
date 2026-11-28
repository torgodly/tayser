<?php

declare(strict_types=1);

namespace App\Exceptions\Ledger;

use App\Exceptions\DomainRefusal;

/**
 * The entry has already been reversed.
 */
final class EntryAlreadyReversed extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('ledger.errors.already_reversed');
    }
}
