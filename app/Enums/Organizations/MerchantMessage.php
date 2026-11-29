<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * Text messages a store's owner receives about the store itself: suspension and reinstatement
 * (A-3.2), the rate p, and transfer-account changes (MW-11.4).
 */
enum MerchantMessage: string
{
    case Suspended = 'suspended';
    case Reinstated = 'reinstated';
    case RateChanged = 'rate_changed';
    case AccountChangeUnderReview = 'account_change_under_review';
    case AccountChangeConfirmed = 'account_change_confirmed';
    case AccountChangeRejected = 'account_change_rejected';

    /**
     * @param  array<string, string>  $replace
     */
    public function text(array $replace = [], ?string $locale = null): string
    {
        return __('organizations.merchant_sms.'.$this->value, $replace, $locale);
    }
}
