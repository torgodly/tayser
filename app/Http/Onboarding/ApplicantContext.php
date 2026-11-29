<?php

declare(strict_types=1);

namespace App\Http\Onboarding;

use App\Data\Organizations\VerifiedApplicant;
use App\Models\MerchantApplication;

/**
 * The verified applicant of this browser session and their application.
 */
final readonly class ApplicantContext
{
    public function __construct(public VerifiedApplicant $applicant, public MerchantApplication $application) {}
}
