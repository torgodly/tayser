<?php

declare(strict_types=1);

namespace App\States\Organizations;

/**
 * The owner accepted the agreement by code and the store is active (MW-0.6 «المتجر مفعّل»).
 */
final class Activated extends MerchantApplicationStatus
{
    public static string $name = 'activated';
}
