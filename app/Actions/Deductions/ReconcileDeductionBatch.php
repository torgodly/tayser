<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Deductions\DeductionResult;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\DeductionBatch;
use App\Models\User;
use App\States\Deductions\Reconciled;
use App\States\Deductions\ResultsImported;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Closes the review of a batch's results (B-5.2 «مراجعة الفروق»): every installment has a result
 * and every discrepancy a decision, and the totals the approval dialog shows are fixed: successful
 * deductions, and failures including partial ones (GS7-01). The system reconciles API batches.
 */
class ReconcileDeductionBatch
{
    use AsAction;

    public function handle(?User $actor, DeductionBatch $batch): DeductionBatch
    {
        if ($actor !== null) {
            Gate::forUser($actor)->authorize('manage', $batch);
        }

        return DB::transaction(function () use ($batch): DeductionBatch {
            $locked = DeductionBatch::query()->lockForUpdate()->findOrFail($batch->id);

            if (! $locked->status instanceof ResultsImported) {
                throw new CollectionRefused(CollectionRefusalReason::WrongStep);
            }

            $this->ensureComplete($locked);

            $succeeded = $locked->attempts()->where('result', DeductionResult::Success);
            $failed = $locked->attempts()->whereIn('result', [DeductionResult::Failed, DeductionResult::PartialAsFailed]);
            $locked->forceFill([
                'succeeded_count' => $succeeded->count(),
                'succeeded_amount' => (int) $succeeded->sum('amount'),
                'failed_count' => $failed->count(),
                'failed_amount' => (int) $failed->sum('amount'),
                'reconciled_at' => now(),
            ]);
            $locked->status->transitionTo(Reconciled::class);

            return $locked;
        });
    }

    private function ensureComplete(DeductionBatch $batch): void
    {
        $undecided = $batch->discrepancies()->undecided()->count();

        if ($undecided > 0) {
            throw new CollectionRefused(CollectionRefusalReason::DiscrepanciesUndecided, ['count' => $undecided]);
        }

        $missing = $batch->attempts()->whereNull('result')->count();

        if ($missing > 0) {
            throw new CollectionRefused(CollectionRefusalReason::ResultsMissing, ['count' => $missing]);
        }
    }
}
