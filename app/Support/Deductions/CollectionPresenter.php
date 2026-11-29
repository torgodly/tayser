<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\DeductionDiscrepancy;
use App\Models\Installment;
use App\Models\MerchantTransfer;

/**
 * Allow-listed rows for the collection screens (docs/domain.md §8.2): public IDs and references,
 * never internal IDs. The bank sees its customer's name and a masked account; the store sees the
 * abbreviated name only («سالم و.») and never a salary, limit or account (MW-6.2). Amounts are
 * dirham; labels are in the viewer's locale.
 */
final class CollectionPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function installment(Installment $installment, bool $forBank): array
    {
        $plan = $installment->plan;
        $customer = $plan->customer;

        return [
            'public_id' => $installment->public_id,
            'reference' => $installment->reference,
            'sequence' => $installment->sequence,
            'of' => $plan->months,
            'order_reference' => $plan->order->reference,
            'plan' => $plan->public_id,
            'customer' => $forBank ? $customer->name : $customer->shopperDisplayName(),
            'account' => $forBank && $customer->account_number !== null ? self::maskedAccount($customer->account_number) : null,
            'merchant' => $forBank ? $plan->merchant->trade_name : null,
            'due_month' => $installment->due_month->format('Y-m'),
            'amount' => $installment->amount,
            'status' => $installment->status->getValue(),
            'status_label' => $installment->status->label(),
            'method' => $installment->deduction_method?->value,
            'receipt' => $forBank ? $installment->receipt_reference : null,
            'moved_from' => $installment->moved_from_id !== null,
            'attempts' => $installment->relationLoaded('deductionAttempts')
                ? $installment->deductionAttempts->map(fn (DeductionAttempt $attempt): array => self::attempt($attempt))->values()->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function attempt(DeductionAttempt $attempt): array
    {
        return [
            'attempt_no' => $attempt->attempt_no,
            'amount' => $attempt->amount,
            'result' => $attempt->result?->value,
            'reason' => $attempt->reason?->value,
            'reason_label' => $attempt->reason?->label(),
            'reported_amount' => $attempt->reported_amount,
            'resulted_at' => $attempt->resulted_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function batch(DeductionBatch $batch): array
    {
        return [
            'public_id' => $batch->public_id,
            'reference' => $batch->reference,
            'attempt_no' => $batch->attempt_no,
            'method' => $batch->method->value,
            'status' => $batch->status->getValue(),
            'status_label' => $batch->status->label(),
            'expected_count' => $batch->expected_count,
            'expected_amount' => $batch->expected_amount,
            'succeeded_count' => $batch->succeeded_count,
            'succeeded_amount' => $batch->succeeded_amount,
            'failed_count' => $batch->failed_count,
            'failed_amount' => $batch->failed_amount,
            'undecided_discrepancies' => (int) ($batch->getAttribute('undecided_discrepancies_count') ?? 0),
            'imported_by' => $batch->relationLoaded('importedBy') ? $batch->importedBy?->name : null,
            'exported_at' => $batch->exported_at?->toIso8601String(),
            'approved_at' => $batch->approved_at?->toIso8601String(),
            'integration_down' => $batch->integration_down_at !== null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function discrepancy(DeductionDiscrepancy $discrepancy): array
    {
        $installment = $discrepancy->attempt?->installment;

        return [
            'public_id' => $discrepancy->public_id,
            'row' => $discrepancy->row_number,
            'kind' => $discrepancy->kind->value,
            'kind_label' => $discrepancy->kind->label(),
            'installment' => ($installment === null ? $discrepancy->reported_reference : $installment->reference),
            'customer' => $installment?->plan->customer->name,
            'account' => $discrepancy->reported_account === null ? null : self::maskedAccount($discrepancy->reported_account),
            'reported_amount' => $discrepancy->reported_amount,
            'expected_amount' => $discrepancy->expected_amount,
            'decision' => $discrepancy->decision?->value,
            'allowed_decisions' => array_map(fn ($decision): string => $decision->value, $discrepancy->kind->allowedDecisions()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function transfer(MerchantTransfer $transfer, bool $forBank): array
    {
        return [
            'public_id' => $transfer->public_id,
            'reference' => $transfer->reference(),
            'month' => $transfer->month->format('Y-m'),
            'scheduled_on' => $transfer->scheduled_on->toDateString(),
            'merchant' => $forBank ? $transfer->merchant->trade_name : null,
            'bank' => $forBank ? null : $transfer->bank->name,
            'amount' => $transfer->amount,
            'installment_count' => $transfer->installment_count,
            'status' => $transfer->status->getValue(),
            'status_label' => $transfer->status->label(),
            'paused_reason' => $transfer->paused_reason?->value,
            'paused_reason_label' => $transfer->paused_reason?->label(),
            'bank_reference' => $transfer->bank_reference,
            'received_at' => $transfer->received_at?->toIso8601String(),
        ];
    }

    /**
     * An account number with only its last four digits (`••• 5678`, as B-6.0 shows accounts).
     */
    private static function maskedAccount(string $account): string
    {
        return '••• '.substr((string) preg_replace('/\D/', '', $account), -4);
    }
}
