<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Data\Deductions\ReportedDeduction;
use App\Enums\Deductions\AttemptSource;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Deductions\DeductionResult;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\User;
use App\States\Deductions\ResultsImported;
use Illuminate\Database\Eloquent\Collection;

/**
 * Records what the bank reported on a batch's attempts (R3.2): each result on its attempt, a
 * failure always with a reason (a partial deduction is a failure, R4.2), and the batch moved to
 * results_imported. Results stay provisional until the batch is approved. Runs inside the caller's
 * transaction, on a locked batch that still accepts results.
 */
final class AttemptResults
{
    public static function lockAccepting(DeductionBatch $batch): DeductionBatch
    {
        $locked = DeductionBatch::query()->with('bank')->lockForUpdate()->findOrFail($batch->id);

        if (! $locked->status->acceptsResults()) {
            throw new CollectionRefused(CollectionRefusalReason::WrongStep);
        }

        return $locked;
    }

    /**
     * The batch's attempts keyed by installment reference.
     *
     * @return Collection<string, DeductionAttempt>
     */
    public static function byReference(DeductionBatch $batch): Collection
    {
        return $batch->attempts()->with('installment.plan.customer')->get()
            ->keyBy(fn (DeductionAttempt $attempt): string => $attempt->installment->reference);
    }

    /**
     * @param  list<ReportedDeduction>  $reported
     */
    public static function recordAll(DeductionBatch $batch, array $reported, AttemptSource $source, ?User $actor): void
    {
        $attempts = self::byReference($batch);

        foreach ($reported as $result) {
            $attempt = $attempts->get($result->installmentReference) ?? throw new CollectionRefused(CollectionRefusalReason::UnknownInstallment, ['reference' => $result->installmentReference]);
            self::record($attempt, $result, $source, $actor);
        }

        self::markImported($batch);
    }

    public static function record(DeductionAttempt $attempt, ReportedDeduction $result, AttemptSource $source, ?User $actor): void
    {
        $failed = ! $result->result->isSuccess();

        $attempt->forceFill([
            'result' => $result->result,
            'reason' => $failed ? ($result->reason ?? self::defaultReason($result->result)) : null,
            'reported_amount' => $result->reportedAmount ?? ($failed ? 0 : $attempt->amount),
            'reported_on' => $result->reportedOn?->toDateString(),
            'source' => $source,
            'recorded_by_id' => $actor?->id,
            'resulted_at' => now(),
        ])->save();
    }

    public static function markImported(DeductionBatch $batch): void
    {
        if (! $batch->status instanceof ResultsImported) {
            $batch->status->transitionTo(ResultsImported::class);
        }
    }

    private static function defaultReason(DeductionResult $result): DeductionFailureReason
    {
        return $result === DeductionResult::PartialAsFailed ? DeductionFailureReason::PartialDeduction : DeductionFailureReason::InsufficientBalance;
    }
}
