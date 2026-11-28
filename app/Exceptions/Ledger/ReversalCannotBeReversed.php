<?php

declare(strict_types=1);

namespace App\Exceptions\Ledger;

use App\Exceptions\DomainRefusal;

/**
 * A reversing entry cannot itself be reversed; a new entry corrects it.
 */
final class ReversalCannotBeReversed extends DomainRefusal
{
    public function __construct()
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('ledger.errors.reversal_not_reversible');
    }
}
