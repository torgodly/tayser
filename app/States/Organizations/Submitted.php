<?php

declare(strict_types=1);

namespace App\States\Organizations;

/**
 * Sent with the owner's code and waiting for Tayser operations (MW-0.6 «قيد المراجعة»).
 */
final class Submitted extends MerchantApplicationStatus
{
    public static string $name = 'submitted';
}
