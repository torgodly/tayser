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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Hands the bank's collection staff the batch's deduction file (R3.2, B-5.1 «تحميل القالب»): each
 * customer, the amount and the beneficiary merchant, with empty result columns to fill in. The
 * file holds account numbers, so every download is audited. Returns the path on the private disk;
 * the page action streams it.
 */
class DownloadDeductionFile
{
    use AsAction;

    public function handle(User $actor, DeductionBatch $batch): string
    {
        Gate::forUser($actor)->authorize('manage', $batch);

        if ($batch->export_path === null || ! Storage::disk('local')->exists($batch->export_path)) {
            throw new CollectionRefused(CollectionRefusalReason::WrongStep);
        }

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::DeductionFileExported,
            actor: $actor,
            organization: $actor->organization,
            subject: $batch,
            after: ['reference' => $batch->reference, 'rows' => $batch->expected_count],
        ));

        return $batch->export_path;
    }
}
