<?php

declare(strict_types=1);

namespace App\Enums\LimitIncrease;

/**
 * Why the merchant asks (MW-8.1 «سبب الطلب»): one choice, the most common at the point of sale first; «سبب آخر» needs a short text.
 */
enum LimitIncreaseReason: string
{
    case InstallmentAboveAvailable = 'installment_above_available';
    case HigherValueProduct = 'higher_value_product';
    case MultipleItems = 'multiple_items';
    case Other = 'other';

    public function requiresNote(): bool
    {
        return $this === self::Other;
    }

    public function label(): string
    {
        return __('limit_increase.enums.limit_increase_reason.'.$this->value);
    }
}
