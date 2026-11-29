<?php

declare(strict_types=1);

namespace App\Data\Deductions;

use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Deductions\DeductionResult;
use Carbon\CarbonImmutable;

/**
 * One installment's result as the bank reports it (API answer or the officer's mark, R3.2). A
 * failure carries its reason; the amount is what the bank says it took.
 */
final readonly class ReportedDeduction
{
    public function __construct(
        public string $installmentReference,
        public DeductionResult $result,
        public ?DeductionFailureReason $reason = null,
        public ?int $reportedAmount = null,
        public ?CarbonImmutable $reportedOn = null,
    ) {}

    public static function success(string $installmentReference): self
    {
        return new self($installmentReference, DeductionResult::Success);
    }

    public static function failure(string $installmentReference, DeductionFailureReason $reason): self
    {
        return new self($installmentReference, DeductionResult::Failed, $reason, 0);
    }
}
