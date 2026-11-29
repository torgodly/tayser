<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * The independent consents the owner gives before submitting (MW-0.4 step 8.2); all are required.
 */
enum ApplicationConsent: string
{
    case Terms = 'terms';
    case DataProcessing = 'data_processing';
    case AccountVerification = 'account_verification';

    public function label(?string $locale = null): string
    {
        return __('organizations.enums.application_consent.'.$this->value, [], $locale);
    }
}
