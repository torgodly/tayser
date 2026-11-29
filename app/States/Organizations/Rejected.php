<?php

declare(strict_types=1);

namespace App\States\Organizations;

/**
 * Rejected with a written reason; the data is kept and the applicant may re-apply (GS1-05).
 */
final class Rejected extends MerchantApplicationStatus
{
    public static string $name = 'rejected';
}
