<?php

declare(strict_types=1);

namespace App\Data\LimitIncrease;

use App\Data\Governance\SensitiveValue;
use App\Support\LimitIncrease\LimitIncreaseMath;
use App\Support\LimitIncrease\LimitIncreaseTimeline;
use App\Support\Money\Lyd;

/**
 * The bank's review drawer (B-4.1, B-4.2): the queue row, the approved salary (masked unless the
 * viewer opened a reveal window), deductions elsewhere and Tayser installments already running,
 * how much the officer may approve alone, the customer's consent, the officer's recommendation,
 * the decision and the timeline. Repayment history comes with the Deductions domain.
 */
final readonly class BankLimitIncreaseReview
{
    public function __construct(
        public BankLimitIncreaseRow $row,
        public ?SensitiveValue $salary,
        public Lyd $existingDeductions,
        public Lyd $tayserInstallments,
        public ?string $approvalPublicId,
    ) {}

    public function officerMaxIncrease(): Lyd
    {
        $request = $this->row->request;

        return LimitIncreaseMath::officerMaxIncrease($request->customer, $request->bank->officer_limit_ratio_bps);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $request = $this->row->request;

        return [
            ...$this->row->toArray(),
            'salary' => $this->salary?->toArray(),
            'existing_deductions_amount' => $this->existingDeductions->dirham(),
            'tayser_installments_amount' => $this->tayserInstallments->dirham(),
            'officer_limit_ratio_bps' => $request->bank->officer_limit_ratio_bps,
            'officer_max_increase_amount' => $this->officerMaxIncrease()->dirham(),
            'reason' => $request->reason->value,
            'reason_label' => $request->reason->label(),
            'reason_note' => $request->reason_note,
            'customer_consented_at' => $request->reachedBank() ? $request->customer_responded_at?->toIso8601String() : null,
            'recommendation' => $request->recommended_at === null ? null : [
                'by' => $request->recommendedBy?->name,
                'increase_amount' => $request->recommended_amount,
                'note' => $request->recommendation_note,
                'at' => $request->recommended_at->toIso8601String(),
                'approval_public_id' => $this->approvalPublicId,
            ],
            'decided_by' => $request->decidedBy?->name,
            'decided_at' => $request->decided_at?->toIso8601String(),
            'rejection_reason' => $request->rejection_reason?->value,
            'rejection_reason_label' => $request->rejection_reason?->label(),
            'rejection_note' => $request->rejection_note,
            'timeline' => LimitIncreaseTimeline::for($request),
        ];
    }
}
