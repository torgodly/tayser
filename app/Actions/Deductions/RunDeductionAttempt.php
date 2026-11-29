<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Models\Bank;
use App\Models\DeductionBatch;
use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * One of a bank's two monthly attempts (Changelog 3.2): drafts the batch and sends it through the
 * bank's gateway. Idempotent, like both steps: a batch already sent is returned as it is.
 */
class RunDeductionAttempt
{
    use AsAction;

    public function handle(Bank $bank, CarbonImmutable $month, int $attemptNo): ?DeductionBatch
    {
        $batch = PrepareDeductionBatch::run($bank, $month, $attemptNo);

        return $batch === null ? null : SubmitDeductionBatch::run($batch);
    }
}
