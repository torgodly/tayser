<?php

declare(strict_types=1);

namespace App\Data\Customers;

use App\Support\Money\Lyd;

/**
 * A customer's monthly limit before and after a recalculation (B-3.2 «المتاح الشهري»).
 */
final readonly class AvailableChange
{
    public function __construct(public Lyd $before, public Lyd $after) {}

    public function changed(): bool
    {
        return ! $this->before->equals($this->after);
    }
}
