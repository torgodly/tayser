<?php

declare(strict_types=1);

namespace App\Enums\Customers;

/**
 * Stable reason codes for refusing a customer operation; `over_limit` is the checkout code of
 * docs/domain.md §8.1.
 */
enum CustomerRefusalReason: string
{
    case AlreadyRegistered = 'already_registered';
    case NotActive = 'not_active';
    case PurchaseBlocked = 'purchase_blocked';
    case OverLimit = 'over_limit';
    case DeductionRunning = 'deduction_running';
    case SalaryUpdatePending = 'salary_update_pending';
    case SalaryUnchanged = 'salary_unchanged';
    case SalaryUpdateDecided = 'salary_update_decided';
    case NotSuspended = 'not_suspended';
    case NoteRequired = 'note_required';
    case HolderAlreadyReleased = 'holder_already_released';
    case NoActiveHold = 'no_active_hold';

    public function message(): string
    {
        return __('customers.refusals.'.$this->value);
    }
}
