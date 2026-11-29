<?php

declare(strict_types=1);

namespace App\States\Organizations;

/**
 * Being filled in by the applicant; kept 30 days after the last save (MW-0.4 «استكمال الطلب»).
 */
final class Draft extends MerchantApplicationStatus
{
    public static string $name = 'draft';
}
