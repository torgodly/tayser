<?php

declare(strict_types=1);

namespace App\States\Activation;

/**
 * Approved on the bank's salary, which differs from the declared one: the customer accepts it or
 * corrects their salary (GS2-04).
 */
final class AwaitingCustomer extends ActivationStatus
{
    public static string $name = 'awaiting_customer';
}
