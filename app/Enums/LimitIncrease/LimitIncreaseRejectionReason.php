<?php

declare(strict_types=1);

namespace App\Enums\LimitIncrease;

/**
 * Why the bank rejects (B-4.3 «لماذا ترفض الرفع؟»); «سبب آخر» needs a note. The merchant only sees a generic reason.
 */
enum LimitIncreaseRejectionReason: string
{
    case HighDeductionRatio = 'high_deduction_ratio';
    case LateRepayments = 'late_repayments';
    case UnstableSalary = 'unstable_salary';
    case RecentlyRejected = 'recently_rejected';
    case Other = 'other';

    public function requiresNote(): bool
    {
        return $this === self::Other;
    }

    public function label(): string
    {
        return __('limit_increase.enums.limit_increase_rejection_reason.'.$this->value);
    }
}
