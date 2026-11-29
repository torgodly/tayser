<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Deductions\ReportedDeduction;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\AttemptSource;
use App\Enums\Governance\AuditEvent;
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
 * provisional until the batch is approved; an unknown installment refuses the whole mark.
 */
class MarkDeductionResults
{
    use AsAction;

    /**
     * @param  list<ReportedDeduction>  $marks
     */
    public function handle(User $actor, DeductionBatch $batch, array $marks): DeductionBatch
    {
        Gate::forUser($actor)->authorize('manage', $batch);

        if ($marks === []) {
            throw new InvalidArgumentException('Mark at least one installment.');
        }

        return DB::transaction(function () use ($actor, $batch, $marks): DeductionBatch {
            $locked = AttemptResults::lockAccepting($batch);
            AttemptResults::recordAll($locked, $marks, AttemptSource::Manual, $actor);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::DeductionResultsMarked,
                actor: $actor,
                organization: $locked->bank,
                subject: $locked,
                after: ['marks' => array_map(fn (ReportedDeduction $mark): array => [
                    'installment' => $mark->installmentReference,
                    'result' => $mark->result->value,
                    'reason' => $mark->reason?->value,
                ], $marks)],
            ));

            return $locked;
        });
    }
}
