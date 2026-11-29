<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use App\Models\MerchantApplication;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * The public applicant once they proved their phone with a code (MW-0.4 step 0.2). The HTTP layer
 * keeps it in the session; an applicant only ever reaches the application of that phone.
 */
final readonly class VerifiedApplicant
{
    public function __construct(public PhoneNumber $phone) {}

    public function owns(MerchantApplication $application): bool
    {
        return $application->owner_phone === $this->phone->formatE164();
    }
}
