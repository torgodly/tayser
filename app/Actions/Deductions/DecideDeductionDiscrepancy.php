<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Deductions\ReportedDeduction;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\AttemptSource;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Deductions\DeductionResult;
use App\Enums\Deductions\DiscrepancyDecision;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\DeductionDiscrepancy;
use App\Models\User;
use App\Support\Deductions\AttemptResults;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The officer's decision on a discrepancy (B-5.2 drawer, «قرارك يُسجّل في سجل التدقيق»): a partial
 * deduction is approved as failed and retried on the retry day, a higher amount is recorded as the
 * installment deducted (the excess goes back to the customer outside Tayser), and any row may be
 * left out. A duplicate row from a corrected results file may replace the result already recorded,
 * with a reason and before the batch is approved (wave 3 M3): the correction is audited with the
 * old and new result, and the batch goes back to results_imported to be reconciled again.
 */
class DecideDeductionDiscrepancy
{
    use AsAction;

    public const int NOTE_MAX_LENGTH = 200;

    public function handle(User $actor, DeductionDiscrepancy $discrepancy, DiscrepancyDecision $decision, ?string $reason = null): DeductionDiscrepancy
    {
        $batch = $discrepancy->batch()->firstOrFail();
        Gate::forUser($actor)->authorize('manage', $batch);
        $reason = $this->ensureAllowed($discrepancy, $decision, $reason);

        return DB::transaction(function () use ($actor, $batch, $discrepancy, $decision, $reason): DeductionDiscrepancy {
            $batch = AttemptResults::lockAccepting($batch);
            $locked = DeductionDiscrepancy::query()->with('attempt.installment')->lockForUpdate()->findOrFail($discrepancy->id);

            if ($locked->decision !== null) {
                throw new CollectionRefused(CollectionRefusalReason::WrongStep);
            }

            $attempt = $locked->attempt;

            if ($attempt !== null && $decision === DiscrepancyDecision::ReplaceResult) {
                $this->replace($actor, $batch, $locked, $attempt, (string) $reason);
            } elseif ($attempt !== null && $decision !== DiscrepancyDecision::Exclude) {
                AttemptResults::record($attempt, $this->result($locked, $attempt, $decision), AttemptSource::File, $actor);
            }

            $locked->forceFill(['decision' => $decision, 'decision_note' => $reason, 'decided_at' => now()])->decidedBy()->associate($actor)->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::DeductionDiscrepancyDecided,
                actor: $actor,
                organization: $batch->bank,
                subject: $locked,
                reason: $reason,
                after: ['batch' => $batch->reference, 'row' => $locked->row_number, 'kind' => $locked->kind->value, 'decision' => $decision->value],
            ));

            return $locked;
        });
    }

    /**
     * @return string|null the trimmed reason
     */
    private function ensureAllowed(DeductionDiscrepancy $discrepancy, DiscrepancyDecision $decision, ?string $reason): ?string
    {
        $reason = $reason === null ? null : trim($reason);

        if (! in_array($decision, $discrepancy->kind->allowedDecisions(), true)) {
            throw new CollectionRefused(CollectionRefusalReason::DecisionNotAllowed);
        }

        if ($decision === DiscrepancyDecision::ReplaceResult && ($reason === null || $reason === '' || mb_strlen($reason) > self::NOTE_MAX_LENGTH)) {
            throw new CollectionRefused(CollectionRefusalReason::CorrectionReasonRequired);
        }

        return $reason === '' ? null : $reason;
    }

    private function replace(User $actor, DeductionBatch $batch, DeductionDiscrepancy $discrepancy, DeductionAttempt $attempt, string $reason): void
    {
        $before = ['result' => $attempt->result?->value, 'reported_amount' => $attempt->reported_amount];
        AttemptResults::record($attempt, $this->corrected($discrepancy, $attempt), AttemptSource::File, $actor);
        AttemptResults::markImported($batch);
        $batch->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::DeductionResultCorrected,
            actor: $actor,
            organization: $batch->bank,
            subject: $attempt,
            reason: $reason,
            before: $before,
            after: ['batch' => $batch->reference, 'installment' => $attempt->installment->reference, 'result' => $attempt->result?->value, 'reported_amount' => $attempt->reported_amount],
        ));
    }

    /**
     * The corrected row read as the matcher reads a clean row: the full amount (or more) is a
     * deduction, zero a failure, anything between a partial deduction counted as failed (R4.2).
     */
    private function corrected(DeductionDiscrepancy $discrepancy, DeductionAttempt $attempt): ReportedDeduction
    {
        $amount = (int) $discrepancy->reported_amount;
        $on = $discrepancy->reported_on === null ? null : CarbonImmutable::instance($discrepancy->reported_on);
        $reference = $attempt->installment->reference;

        return match (true) {
            $amount >= $attempt->amount => new ReportedDeduction($reference, DeductionResult::Success, null, $amount, $on),
            $amount === 0 => new ReportedDeduction($reference, DeductionResult::Failed, DeductionFailureReason::Other, 0, $on),
            default => new ReportedDeduction($reference, DeductionResult::PartialAsFailed, DeductionFailureReason::PartialDeduction, $amount, $on),
        };
    }

    private function result(DeductionDiscrepancy $discrepancy, DeductionAttempt $attempt, DiscrepancyDecision $decision): ReportedDeduction
    {
        $on = $discrepancy->reported_on === null ? null : CarbonImmutable::instance($discrepancy->reported_on);

        return $decision === DiscrepancyDecision::RecordDeducted
            ? new ReportedDeduction($attempt->installment->reference, DeductionResult::Success, null, $discrepancy->reported_amount, $on)
            : new ReportedDeduction($attempt->installment->reference, DeductionResult::PartialAsFailed, DeductionFailureReason::PartialDeduction, $discrepancy->reported_amount, $on);
    }
}
