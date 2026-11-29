<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\CollectionAlert;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Deductions\DeductionMethod;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\Models\User;
use App\States\Deductions\Approved;
use App\States\Deductions\Reconciled;
use App\States\Plans\InstallmentStatus\Due;
use App\States\Plans\InstallmentStatus\PendingBankConfirmation;
use App\Support\Deductions\CollectionNotifier;
use App\Support\Deductions\InstallmentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Approves a reconciled batch (B-5.2 «اعتماد», GS7-01): «الاعتماد يحدّث الكل». Each successful
 * attempt deducts its installment; a first attempt that failed waits for the retry day; a retry
 * that failed moves the installment to the end of the plan. Customers are texted, and each store
 * hears once about its failed installments (R4.5). The system approves API batches.
 */
class ApproveDeductionBatch
{
    use AsAction;

    public function handle(?User $actor, DeductionBatch $batch): DeductionBatch
    {
        if ($actor !== null) {
            Gate::forUser($actor)->authorize('manage', $batch);
        }

        return DB::transaction(function () use ($actor, $batch): DeductionBatch {
            $locked = DeductionBatch::query()->with('bank')->lockForUpdate()->findOrFail($batch->id);

            if (! $locked->status instanceof Reconciled) {
                throw new CollectionRefused(CollectionRefusalReason::WrongStep);
            }

            $failures = $this->apply($locked);
            $locked->forceFill(['approved_at' => now()])->approvedBy()->associate($actor);
            $locked->status->transitionTo(Approved::class);
            $this->notifyMerchants($locked, $failures);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::DeductionBatchApproved,
                actor: $actor,
                organization: $locked->bank,
                subject: $locked,
                after: ['succeeded_count' => $locked->succeeded_count, 'succeeded_amount' => $locked->succeeded_amount, 'failed_count' => $locked->failed_count, 'failed_amount' => $locked->failed_amount],
            ));

            return $locked;
        });
    }

    /**
     * @return Collection<int, DeductionAttempt> the failed attempts
     */
    private function apply(DeductionBatch $batch): Collection
    {
        $attempts = $batch->attempts()->with(['installment.plan.customer', 'installment.plan.merchant', 'installment.plan.bank'])->orderBy('id')->get()
            ->filter(fn (DeductionAttempt $attempt): bool => $this->awaitsThisResult($batch, $attempt->installment))->values();
        $method = $batch->method === DeductionMethod::Api ? DeductionMethod::Api : DeductionMethod::File;

        foreach ($attempts as $attempt) {
            $installment = $attempt->installment;
            $installment->forceFill(['attempts' => $installment->attempts + 1]);

            match (true) {
                $attempt->succeeded() => InstallmentCollection::deducted($installment, $method),
                $batch->isRetry() => InstallmentCollection::failMonth($installment),
                default => InstallmentCollection::retrying($installment),
            };
        }

        return $attempts->reject(fn (DeductionAttempt $attempt): bool => $attempt->succeeded())->values();
    }

    /**
     * Only an installment still waiting for this batch's answer takes it: one paid at a branch or
     * moved to the end meanwhile is left as it is (its pending attempt was cancelled, H1).
     */
    private function awaitsThisResult(DeductionBatch $batch, Installment $installment): bool
    {
        return $batch->isRetry()
            ? $installment->awaitsRetry()
            : $installment->attempts === 0 && ($installment->status instanceof Due || $installment->status instanceof PendingBankConfirmation);
    }

    /**
     * @param  Collection<int, DeductionAttempt>  $failures
     */
    private function notifyMerchants(DeductionBatch $batch, Collection $failures): void
    {
        $failures->groupBy(fn (DeductionAttempt $attempt): int => $attempt->installment->plan->merchant_id)
            ->each(function (Collection $attempts) use ($batch): void {
                $merchant = $attempts->firstOrFail()->installment->plan->merchant;

                CollectionNotifier::merchant($merchant, CollectionAlert::DeductionsFailed, [
                    'batch' => $batch->reference,
                    'count' => $attempts->count(),
                    'amount' => (int) $attempts->sum('amount'),
                    'attempt_no' => $batch->attempt_no,
                ]);
            });
    }
}
