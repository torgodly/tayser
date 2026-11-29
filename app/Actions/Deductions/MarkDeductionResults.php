<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Deductions\ReportedDeduction;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\AttemptSource;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\User;
use App\Support\Deductions\AttemptResults;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank officer marks results in the dashboard, one by one or in bulk (R3.2 «يعلّم النتيجة في
 * اللوحة»): deducted, or failed with a reason (a partial deduction is a failure). Marks are
 * provisional until the batch is approved; an unknown installment refuses the whole mark. A mark
 * never silently overwrites a recorded result (wave 3 M3): correcting one needs a reason, and the
 * old and new results are audited.
 */
class MarkDeductionResults
{
    use AsAction;

    /**
     * @param  list<ReportedDeduction>  $marks
     */
    public function handle(User $actor, DeductionBatch $batch, array $marks, ?string $correctionReason = null): DeductionBatch
    {
        Gate::forUser($actor)->authorize('manage', $batch);
        $correctionReason = $correctionReason === null ? null : trim($correctionReason);

        if ($marks === []) {
            throw new InvalidArgumentException('Mark at least one installment.');
        }

        if ($correctionReason !== null && ($correctionReason === '' || mb_strlen($correctionReason) > DecideDeductionDiscrepancy::NOTE_MAX_LENGTH)) {
            throw new CollectionRefused(CollectionRefusalReason::CorrectionReasonRequired);
        }

        return DB::transaction(function () use ($actor, $batch, $marks, $correctionReason): DeductionBatch {
            $locked = AttemptResults::lockAccepting($batch);
            $before = $this->recorded($locked, $marks, $correctionReason);
            AttemptResults::recordAll($locked, $marks, AttemptSource::Manual, $actor);

            RecordAuditEntry::run(new AuditRecord(
                event: $before === [] ? AuditEvent::DeductionResultsMarked : AuditEvent::DeductionResultCorrected,
                actor: $actor,
                organization: $locked->bank,
                subject: $locked,
                reason: $correctionReason,
                before: $before === [] ? [] : ['marks' => $before],
                after: ['marks' => array_map(fn (ReportedDeduction $mark): array => [
                    'installment' => $mark->installmentReference,
                    'result' => $mark->result->value,
                    'reason' => $mark->reason?->value,
                ], $marks)],
            ));

            return $locked;
        });
    }

    /**
     * The results the marks would overwrite, refused unless a correction reason was given.
     *
     * @param  list<ReportedDeduction>  $marks
     * @return list<array{installment: string, result: string|null, reported_amount: int|null}>
     */
    private function recorded(DeductionBatch $batch, array $marks, ?string $correctionReason): array
    {
        $references = array_map(fn (ReportedDeduction $mark): string => $mark->installmentReference, $marks);
        $answered = AttemptResults::byReference($batch)
            ->filter(fn (DeductionAttempt $attempt, string $reference): bool => $attempt->hasResult() && in_array($reference, $references, true));

        if ($answered->isNotEmpty() && $correctionReason === null) {
            throw new CollectionRefused(CollectionRefusalReason::ResultAlreadyRecorded, ['reference' => (string) $answered->keys()->first()]);
        }

        return array_values($answered->map(fn (DeductionAttempt $attempt, string $reference): array => [
            'installment' => $reference, 'result' => $attempt->result?->value, 'reported_amount' => $attempt->reported_amount,
        ])->all());
    }
}
