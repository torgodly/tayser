<?php

declare(strict_types=1);

namespace App\Enums\Deductions;

use App\Contracts\Customers\CustomerText;

/**
 * Text messages a customer receives about their installments (R4.5, GS7-02, GS7-04, GS14-01). No
 * message names the salary or the balance on the account; there are never fees (R4.4).
 */
enum CollectionMessage: string implements CustomerText
{
    case DeductionFailed = 'deduction_failed';
    case InstallmentMoved = 'installment_moved';
    case InstallmentPostponed = 'installment_postponed';
    case PurchasesPaused = 'purchases_paused';
    case PurchasesResumed = 'purchases_resumed';
    case PlanCompleted = 'plan_completed';

    /**
     * @param  array<string, string>  $replace
     */
    public function text(array $replace = []): string
    {
        return (string) __('collections.sms.'.$this->value, $replace);
    }
}
