<?php

declare(strict_types=1);

namespace App\States\LimitIncrease;

/**
 * The customer declined in the app, so the request never reached the bank (MW-8.3).
 */
final class CustomerRejected extends LimitIncreaseStatus
{
    public static string $name = 'customer_rejected';
}
