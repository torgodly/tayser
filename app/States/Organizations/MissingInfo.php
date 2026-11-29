<?php

declare(strict_types=1);

namespace App\States\Organizations;

/**
 * Sent back for named missing items; the applicant completes them and submits again (GS1-04).
 */
final class MissingInfo extends MerchantApplicationStatus
{
    public static string $name = 'missing_info';
}
