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
 * left out. Unknown and duplicate rows can only be left out.
 */
class DecideDeductionDiscrepancy
{
    use AsAction;

    public function handle(User $actor, DeductionDiscrepancy $discrepancy, DiscrepancyDecision $decision): DeductionDiscrepancy
    {
        $batch = $discrepancy->batch()->firstOrFail();
        Gate::forUser($actor)->authorize('manage', $batch);

        if (! in_array($decision, $discrepancy->kind->allowedDecisions(), true)) {
            throw new CollectionRefused(CollectionRefusalReason::DecisionNotAllowed);
        }

        return DB::transaction(function () use ($actor, $batch, $discrepancy, $decision): DeductionDiscrepancy {
            $batch = AttemptResults::lockAccepting($batch);
            $locked = DeductionDiscrepancy::query()->with('attempt.installment')->lockForUpdate()->findOrFail($discrepancy->id);

            if ($locked->decision !== null) {
                throw new CollectionRefused(CollectionRefusalReason::WrongStep);
            }

            if ($locked->attempt !== null && $decision !== DiscrepancyDecision::Exclude) {
                AttemptResults::record($locked->attempt, $this->result($locked, $locked->attempt, $decision), AttemptSource::File, $actor);
            }

            $locked->forceFill(['decision' => $decision, 'decided_at' => now()])->decidedBy()->associate($actor)->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::DeductionDiscrepancyDecided,
                actor: $actor,
                organization: $batch->bank,
                subject: $locked,
                after: ['batch' => $batch->reference, 'row' => $locked->row_number, 'kind' => $locked->kind->value, 'decision' => $decision->value],
            ));

            return $locked;
        });
    }

    private function result(DeductionDiscrepancy $discrepancy, DeductionAttempt $attempt, DiscrepancyDecision $decision): ReportedDeduction
    {
        $on = $discrepancy->reported_on === null ? null : CarbonImmutable::instance($discrepancy->reported_on);

        return $decision === DiscrepancyDecision::RecordDeducted
            ? new ReportedDeduction($attempt->installment->reference, DeductionResult::Success, null, $discrepancy->reported_amount, $on)
            : new ReportedDeduction($attempt->installment->reference, DeductionResult::PartialAsFailed, DeductionFailureReason::PartialDeduction, $discrepancy->reported_amount, $on);
    }
}
