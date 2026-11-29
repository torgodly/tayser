<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Data\Deductions\ReportedDeduction;
use App\Enums\Deductions\AttemptSource;
use App\Models\DeductionBatch;
use App\Support\Deductions\AttemptResults;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Records an API bank's per-installment answer (R3.2 «الطريقة الأوتوماتيك») and, when every
 * installment has a result, reconciles and approves the batch with no person involved: results
 * of an automatic bank need no confirmation (R3.3 applies to manual mode only).
 */
class SettleApiResults
{
    use AsAction;

    /**
     * @param  list<ReportedDeduction>  $results
     */
    public function handle(DeductionBatch $batch, array $results): DeductionBatch
    {
        $locked = DB::transaction(function () use ($batch, $results): DeductionBatch {
            $locked = AttemptResults::lockAccepting($batch);
            AttemptResults::recordAll($locked, $results, AttemptSource::Api, null);

            return $locked;
        });

        if ($locked->attempts()->whereNull('result')->exists()) {
            return $locked;
        }

        return ApproveDeductionBatch::run(null, ReconcileDeductionBatch::run(null, $locked));
    }
}
