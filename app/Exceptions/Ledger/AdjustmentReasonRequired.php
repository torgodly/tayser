<?php

declare(strict_types=1);

namespace App\Exceptions\Ledger;

use App\Exceptions\DomainRefusal;

/**
 * A manual adjustment needs a reason (rules.md R8.6).
 */
final class AdjustmentReasonRequired extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('ledger.errors.reason_required');
    }
}
