<?php

declare(strict_types=1);

namespace App\Exceptions\Billing;

use App\Enums\Billing\BillingRefusalReason;
use App\Exceptions\DomainRefusal;

/**
 * A share-billing step the rules refuse, with a stable reason code.
 */
final class BillingRefused extends DomainRefusal
{
    public function __construct(public readonly BillingRefusalReason $reason)
    {
        parent::__construct($reason->value);
    }

    public function userMessage(): string
    {
        return $this->reason->message();
    }

    public function field(): string
    {
        return 'billing';
    }
}
