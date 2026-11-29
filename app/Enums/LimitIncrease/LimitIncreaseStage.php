<?php

declare(strict_types=1);

namespace App\Enums\LimitIncrease;

/**
 * Who held an expired request: the customer (the merchant may send again) or the bank (a new request waits 30 days, GS4-07).
 */
enum LimitIncreaseStage: string
{
    case Customer = 'customer';
    case Bank = 'bank';

    public function label(): string
    {
        return __('limit_increase.enums.limit_increase_stage.'.$this->value);
    }
}
