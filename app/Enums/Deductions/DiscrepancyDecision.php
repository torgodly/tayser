<?php

declare(strict_types=1);

namespace App\Enums\Deductions;

use App\Enums\Concerns\LabelledInCollections;

/**
 * The officer's decision on a discrepancy (B-5.2 drawer): record the attempt as failed (retried on
 * the retry day), record it as deducted for the installment's amount, or leave the row out.
 */
enum DiscrepancyDecision: string
{
    use LabelledInCollections;

    case RecordFailed = 'record_failed';
    case RecordDeducted = 'record_deducted';
    case ReplaceResult = 'replace_result';
    case Exclude = 'exclude';
}
