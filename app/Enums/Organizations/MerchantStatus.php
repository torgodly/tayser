<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * A merchant's lifecycle: created pending activation when its application is approved, active once
 * the owner accepts the agreement, and suspended or reinstated by Tayser with a second approval
 * (A-3.2). The few transitions are guarded in the actions that make them (ADR 0006).
 */
enum MerchantStatus: string
{
    case PendingActivation = 'pending_activation';
    case Active = 'active';
    case Suspended = 'suspended';

    public function label(?string $locale = null): string
    {
        return __('organizations.enums.merchant_status.'.$this->value, [], $locale);
    }
}
