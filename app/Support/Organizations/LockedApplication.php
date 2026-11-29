<?php

declare(strict_types=1);

namespace App\Support\Organizations;

use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\MerchantApplication;
use App\States\Organizations\MerchantApplicationStatus;

/**
 * Re-reads an application under a row lock inside the caller's transaction and checks it is still
 * at an expected step, so two decisions (or a decision and an edit) can never both apply.
 */
final class LockedApplication
{
    /**
     * @param  class-string<MerchantApplicationStatus>  ...$states
     */
    public static function in(MerchantApplication $application, string ...$states): MerchantApplication
    {
        $locked = MerchantApplication::query()->with('media')->lockForUpdate()->findOrFail($application->id);

        foreach ($states as $state) {
            if ($locked->status instanceof $state) {
                return $locked;
            }
        }

        throw new OnboardingRefused(OnboardingRefusalReason::WrongStep);
    }

    /**
     * The application while the applicant may still change it (draft, or missing items).
     */
    public static function editable(MerchantApplication $application): MerchantApplication
    {
        $locked = self::in($application, MerchantApplicationStatus::class);

        if (! $locked->status->isEditable()) {
            throw new OnboardingRefused(OnboardingRefusalReason::WrongStep);
        }

        return $locked;
    }
}
