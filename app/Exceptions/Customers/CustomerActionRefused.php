<?php

declare(strict_types=1);

namespace App\Exceptions\Customers;

use App\Enums\Customers\CustomerRefusalReason;
use App\Exceptions\DomainRefusal;

/**
 * A customer operation the rules refuse, with a stable reason code (e.g. `over_limit`).
 */
final class CustomerActionRefused extends DomainRefusal
{
    public function __construct(public readonly CustomerRefusalReason $reason)
    {
        parent::__construct($reason->value);
    }

    public function code(): string
    {
        return $this->reason->value;
    }

    public function userMessage(): string
    {
        return $this->reason->message();
    }

    public function field(): string
    {
        return 'customer';
    }
}
