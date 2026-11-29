<?php

declare(strict_types=1);

namespace App\Enums\Deductions;

/**
 * Stable reason codes for refusing a plans, deductions or merchant-transfer step (B-5, B-6.1,
 * GS7-04, GS7-06). Messages live in `collections.refusals`.
 */
enum CollectionRefusalReason: string
{
    case WrongStep = 'wrong_step';
    case InvalidFile = 'invalid_file';
    case ResultsMissing = 'results_missing';
    case DiscrepanciesUndecided = 'discrepancies_undecided';
    case DecisionNotAllowed = 'decision_not_allowed';
    case UnknownInstallment = 'unknown_installment';
    case MonthHasOpenBatches = 'month_has_open_batches';
    case MonthHasPendingInstallments = 'month_has_pending_installments';
    case MonthAlreadyClosed = 'month_already_closed';
    case MonthNotStarted = 'month_not_started';
    case ReceiptRequired = 'receipt_required';
    case TransferPaused = 'transfer_paused';
    case ReferenceRequired = 'reference_required';
    case FlagNotActive = 'flag_not_active';

    /**
     * @param  array<string, string>  $replace
     */
    public function message(array $replace = []): string
    {
        return (string) __('collections.refusals.'.$this->value, $replace);
    }
}
