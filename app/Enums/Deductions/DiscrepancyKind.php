<?php

declare(strict_types=1);

namespace App\Enums\Deductions;

use App\Enums\Concerns\LabelledInCollections;

/**
 * A results-file row that needs the officer's decision before approval (B-5.2): a partial
 * deduction (recorded as failed), an account without an installment, the same installment twice
 * (counted once), or more than the installment (the excess goes back to the customer).
 */
enum DiscrepancyKind: string
{
    use LabelledInCollections;

    case Partial = 'partial';
    case Unknown = 'unknown';
    case Duplicate = 'duplicate';
    case HigherAmount = 'higher_amount';

    /**
     * @return list<DiscrepancyDecision>
     */
    public function allowedDecisions(): array
    {
        return match ($this) {
            self::Partial => [DiscrepancyDecision::RecordFailed, DiscrepancyDecision::Exclude],
            self::HigherAmount => [DiscrepancyDecision::RecordDeducted, DiscrepancyDecision::Exclude],
            self::Duplicate => [DiscrepancyDecision::ReplaceResult, DiscrepancyDecision::Exclude],
            self::Unknown => [DiscrepancyDecision::Exclude],
        };
    }
}
