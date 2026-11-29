<?php

declare(strict_types=1);

namespace App\States\Organizations;

/**
 * Approved: the store exists pending activation until the owner accepts the agreement (MW-0.5).
 */
final class Approved extends MerchantApplicationStatus
{
    public static string $name = 'approved';
}
