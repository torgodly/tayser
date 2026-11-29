<?php

declare(strict_types=1);

namespace App\Enums\LimitIncrease;

/**
 * What merchant and bank staff are told about a limit-increase request (database notifications).
 */
enum LimitIncreaseAlert: string
{
    case ArrivedAtBank = 'arrived_at_bank';
    case NeedsManager = 'needs_manager';
    case BankOverdue = 'bank_overdue';
    case CustomerDeclined = 'customer_declined';
    case Approved = 'approved';
    case PartiallyApproved = 'partially_approved';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function label(): string
    {
        return __('limit_increase.enums.limit_increase_alert.'.$this->value);
    }
}
