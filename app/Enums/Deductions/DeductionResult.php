<?php

declare(strict_types=1);

namespace App\Enums\Deductions;

use App\Enums\Concerns\LabelledInCollections;

/**
 * What the bank reports for one attempt (docs/domain.md §5). A partial deduction takes nothing and
 * counts as failed (R4.2, GS7-02).
 */
enum DeductionResult: string
{
    use LabelledInCollections;

    case Success = 'success';
    case Failed = 'failed';
    case PartialAsFailed = 'partial_as_failed';

    public function isSuccess(): bool
    {
        return $this === self::Success;
    }
}
