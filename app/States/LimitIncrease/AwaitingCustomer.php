<?php

declare(strict_types=1);

namespace App\States\LimitIncrease;

/**
 * Sent by the merchant; the customer has 48 hours to consent in the app (MW-8.2 «بانتظار موافقة الزبون»).
 */
final class AwaitingCustomer extends LimitIncreaseStatus
{
    public static string $name = 'awaiting_customer';
}
