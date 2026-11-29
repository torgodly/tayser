<?php

declare(strict_types=1);

namespace App\Data\LimitIncrease;

use App\Enums\Governance\ApprovalDecision;
use App\Enums\LimitIncrease\LimitIncreaseRejectionReason;
use App\Support\Money\Lyd;

/**
 * A bank manager's second decision on a recommendation (B-4.2, B-4.3): approve the recommended
 * increase or another one up to the request («رفض أو تعديل النسبة»), or reject with a reason.
 */
final readonly class ManagerLimitDecision
{
    private function __construct(
        public ApprovalDecision $decision,
        public ?Lyd $increase,
        public ?LimitIncreaseRejectionReason $rejectionReason,
        public ?string $note,
    ) {}

    /**
     * Approves the recommendation, or the given increase instead.
     */
    public static function approve(?Lyd $increase = null, ?string $note = null): self
    {
        return new self(ApprovalDecision::Approve, $increase, null, $note);
    }

    public static function reject(LimitIncreaseRejectionReason $reason, ?string $note = null): self
    {
        return new self(ApprovalDecision::Reject, null, $reason, $note);
    }

    public function approves(): bool
    {
        return $this->decision === ApprovalDecision::Approve;
    }
}
