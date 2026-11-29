<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * What staff are told about onboarding and merchants: a new or completed application for Tayser
 * operations, an account awaiting Tayser's ownership check or the bank's beneficiary confirmation,
 * and the outcome for the store's owner.
 */
enum OnboardingAlert: string
{
    case ApplicationSubmitted = 'application_submitted';
    case ApplicationResubmitted = 'application_resubmitted';
    case OwnershipReviewNeeded = 'ownership_review_needed';
    case BeneficiaryConfirmationNeeded = 'beneficiary_confirmation_needed';
    case AccountChangeConfirmed = 'account_change_confirmed';
    case AccountChangeRejected = 'account_change_rejected';
    case MerchantSuspended = 'merchant_suspended';
    case MerchantReinstated = 'merchant_reinstated';
    case RateChanged = 'rate_changed';

    public function label(?string $locale = null): string
    {
        return __('organizations.enums.onboarding_alert.'.$this->value, [], $locale);
    }
}
