<?php

declare(strict_types=1);

namespace App\Exceptions\Organizations;

use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\DomainRefusal;

/**
 * An onboarding, merchant or branch step the rules refuse, with a stable reason code (GS1-05).
 */
final class OnboardingRefused extends DomainRefusal
{
    public function __construct(public readonly OnboardingRefusalReason $reason)
    {
        parent::__construct($reason->value);
    }

    public function userMessage(): string
    {
        return $this->reason->message();
    }

    public function field(): string
    {
        return 'onboarding';
    }
}
