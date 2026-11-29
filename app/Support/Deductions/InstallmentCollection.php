<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Actions\Customers\NotifyCustomer;
use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\CollectionMessage;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Deductions\DeductionMethod;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\States\Deductions\Approved;
use App\States\Deductions\DeductionBatchStatus;
use App\States\Deductions\Draft;
use App\States\Deductions\Exported;
use App\States\Deductions\Reconciled;
use App\States\Deductions\ResultsImported;
use App\States\Plans\InstallmentPlanStatus\Completed;
use App\States\Plans\InstallmentStatus\Deducted;
use App\States\Plans\InstallmentStatus\Failed;
use App\States\Plans\InstallmentStatus\InstallmentStatus;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\Retrying;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * What happens to an installment once its month's result is known (R3–R4, GS7-03, GS14-01): it is
 * deducted (posted to the ledger, and the plan completes after its last one), retried on the retry
 * day, or its month fails and it moves to the end of the plan with no fees (posted once per month,
 * the customer told, three failures flag the customer). Runs inside the caller's transaction.
 */
final class InstallmentCollection
{
    public static function deducted(Installment $installment, DeductionMethod $method, ?string $receipt = null): void
    {
        $installment->forceFill(['deduction_method' => $method, 'receipt_reference' => $receipt, 'deducted_at' => now()]);
        $installment->status->transitionTo(Deducted::class);
        CollectionLedger::deducted($installment, CarbonImmutable::now());
        self::completeIfCollected($installment->plan);
    }

    public static function retrying(Installment $installment): void
    {
        $installment->status->transitionTo(Retrying::class);
        NotifyCustomer::run($installment->plan->customer, CollectionMessage::DeductionFailed, [
            'amount' => $installment->amount()->format(),
            'store' => $installment->plan->merchant->trade_name,
            'date' => DeductionCalendar::retryDate($installment->plan->bank, $installment->due_month)->toDateString(),
        ]);
    }

    /**
     * The month failed after the retry (or the officer moved it now): the installment moves to the
     * end of the plan, which grows by one month (R4.3).
     */
    public static function failMonth(Installment $installment): Installment
    {
        if (! $installment->status instanceof Failed) {
            $installment->status->transitionTo(Failed::class);
        }

        $installment->forceFill(['failed_at' => now()]);
        $installment->status->transitionTo(MovedToEnd::class);
        $replacement = self::appendToPlan($installment);
        CollectionLedger::failed($installment, CarbonImmutable::now());

        NotifyCustomer::run($installment->plan->customer, CollectionMessage::InstallmentMoved, [
            'amount' => $installment->amount()->format(),
            'store' => $installment->plan->merchant->trade_name,
            'date' => DeductionCalendar::deductionDate($installment->plan->bank, $replacement->due_month)->toDateString(),
        ]);
        ThreeFailuresFlag::check($installment->plan->customer);

        return $replacement;
    }

    /**
     * Locks the unsettled batches holding one of the installment's attempts, in id order, before
     * the caller locks the installment: the approval's lock order (batch, then its installments).
     */
    public static function lockOpenBatches(Installment $installment): void
    {
        DeductionBatch::query()->whereIn('status', DeductionBatchStatus::unsettledValues())
            ->whereHas('attempts', fn (Builder $attempt) => $attempt->whereBelongsTo($installment))
            ->orderBy('id')->lockForUpdate()->get();
    }

    /**
     * Takes an installment out of a retry the bank has not answered yet, when it was paid at a
     * branch or moved to the end now (B-5.3 «المحاولة الثانية تُلغى»). Once the bank answered it (a
     * result or a results-file row), it is refused: the money may already have been taken, so the
     * officer approves or corrects that batch first. A batch left empty settles at once (approved
     * with nothing in it), so it never blocks the month's close. Runs under lockOpenBatches().
     */
    public static function cancelPendingRetry(Installment $installment): void
    {
        $installment->deductionAttempts()
            ->whereHas('batch', fn (Builder $batch) => $batch->whereIn('status', DeductionBatchStatus::unsettledValues()))
            ->with('batch')->get()
            ->each(function (DeductionAttempt $attempt) use ($installment): void {
                if ($attempt->hasResult() || $attempt->discrepancies()->exists()) {
                    throw new CollectionRefused(CollectionRefusalReason::RetryAlreadyAnswered, ['reference' => $installment->reference, 'batch' => $attempt->batch->reference]);
                }

                $batch = $attempt->batch;
                $batch->forceFill([
                    'expected_count' => max(0, $batch->expected_count - 1),
                    'expected_amount' => max(0, $batch->expected_amount - $attempt->amount),
                ])->save();
                $attempt->delete();
                self::settleIfEmpty($batch);
            });
    }

    private static function settleIfEmpty(DeductionBatch $batch): void
    {
        if ($batch->attempts()->exists()) {
            return;
        }

        if ($batch->status instanceof Draft) {
            $batch->delete();

            return;
        }

        if ($batch->status instanceof Exported) {
            $batch->status->transitionTo(ResultsImported::class);
        }

        if ($batch->status instanceof ResultsImported) {
            $batch->forceFill(['reconciled_at' => now()]);
            $batch->status->transitionTo(Reconciled::class);
        }

        $batch->forceFill(['approved_at' => now(), 'succeeded_count' => 0, 'succeeded_amount' => 0, 'failed_count' => 0, 'failed_amount' => 0]);
        $batch->status->transitionTo(Approved::class);
    }

    private static function appendToPlan(Installment $failed): Installment
    {
        $plan = $failed->plan;
        $last = $plan->installments()->orderByDesc('sequence')->firstOrFail();
        $month = DeductionCalendar::month($last->due_month)->addMonthNoOverflow();

        $replacement = $plan->installments()->make([
            'reference' => $last->siblingReference($last->sequence + 1),
            'sequence' => $last->sequence + 1,
            'due_month' => $month->toDateString(),
            'original_due_month' => $failed->original_due_month->toDateString(),
            'amount' => $failed->amount,
        ]);
        $replacement->movedFrom()->associate($failed)->save();
        $plan->forceFill(['ends_on' => DeductionCalendar::deductionDate($plan->bank, $month)->toDateString()])->save();

        return $replacement;
    }

    private static function completeIfCollected(InstallmentPlan $plan): void
    {
        if (! $plan->isActive() || $plan->installments()->whereIn('status', InstallmentStatus::openValues())->exists()) {
            return;
        }

        $plan->forceFill(['completed_at' => now()]);
        $plan->status->transitionTo(Completed::class);

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::InstallmentPlanCompleted,
            actor: null,
            organization: $plan->bank,
            subject: $plan,
            after: ['months' => $plan->installments()->count(), 'total_amount' => $plan->total_amount],
        ));
        NotifyCustomer::run($plan->customer, CollectionMessage::PlanCompleted, ['store' => $plan->merchant->trade_name]);
    }
}
