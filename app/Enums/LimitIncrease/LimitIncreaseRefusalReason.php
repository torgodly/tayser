<?php

declare(strict_types=1);

namespace App\Enums\LimitIncrease;

/**
 * Stable reason codes for refusing a limit-increase step (MW-8.3 blocking cases, B-4 authority).
 * Codes a merchant sees are generic so they never reveal the customer's account (MW-8.3).
 */
enum LimitIncreaseRefusalReason: string
{
    case CustomerNotEligible = 'customer_not_eligible';
    case RequestAlreadyOpen = 'request_already_open';
    case RecentlyRejected = 'recently_rejected';
    case InvalidAmount = 'invalid_amount';
    case SourceMismatch = 'source_mismatch';
    case NoteRequired = 'note_required';
    case WrongStep = 'wrong_step';
    case DeadlinePassed = 'deadline_passed';
    case ReminderTooSoon = 'reminder_too_soon';
    case ExceedsRequested = 'exceeds_requested';
    case ExceedsSalary = 'exceeds_salary';
    case AboveOfficerAuthority = 'above_officer_authority';
    case WithinOfficerAuthority = 'within_officer_authority';

    /**
     * @param  array<string, string>  $replace
     */
    public function message(array $replace = []): string
    {
        return __('limit_increase.refusals.'.$this->value, $replace);
    }
}
