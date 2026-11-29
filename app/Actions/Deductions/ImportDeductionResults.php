<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\DeductionBatch;
use App\Models\User;
use App\Support\Deductions\AttemptResults;
use App\Support\Deductions\DeductionResultsFile;
use App\Support\Deductions\DeductionResultsMatcher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Imports a manual bank's results file (B-5.1 «رفع ملف خصم», B5-02) and matches it to the batch
 * (B-5.2). A file that is unreadable or lacks the template's columns is refused before anything
 * changes (B5-04). Matched rows record their results; the rest become discrepancies for the
 * officer. Another file can follow until the batch is approved («رفع ملف ثاني»). Only .xlsx,
 * .xls or .csv up to 5 MB, kept on the private disk.
 */
class ImportDeductionResults
{
    use AsAction;

    public const int MAX_KILOBYTES = 5 * 1024;

    /**
     * @return array<string, int> rows, matched, and the count of each discrepancy kind
     */
    public function handle(User $actor, DeductionBatch $batch, UploadedFile $file): array
    {
        Gate::forUser($actor)->authorize('manage', $batch);

        Validator::make(['file' => $file], [
            'file' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:'.self::MAX_KILOBYTES],
        ])->validate();

        if (! $batch->status->acceptsResults()) {
            throw new CollectionRefused(CollectionRefusalReason::WrongStep);
        }

        $rows = DeductionResultsFile::rows((string) $file->getRealPath(), $file->getClientOriginalExtension());
        $path = $file->storeAs("deductions/{$batch->public_id}", 'results-'.str()->ulid()->toBase32().'.'.strtolower($file->getClientOriginalExtension()), 'local');

        return DB::transaction(function () use ($actor, $batch, $rows, $path): array {
            $locked = AttemptResults::lockAccepting($batch);
            $tally = (new DeductionResultsMatcher($locked, AttemptResults::byReference($locked), $actor))->apply($rows);

            $locked->forceFill(['result_path' => $path === false ? null : $path, 'results_imported_at' => now()])->importedBy()->associate($actor);
            AttemptResults::markImported($locked);
            $locked->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::DeductionResultsImported,
                actor: $actor,
                organization: $locked->bank,
                subject: $locked,
                after: $tally,
            ));

            return $tally;
        });
    }
}
