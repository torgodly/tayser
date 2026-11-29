<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Enums\Deductions\CollectionAlert;
use App\Models\DeductionBatch;
use App\States\Deductions\Exported;
use App\States\Deductions\Reconciled;
use App\States\Deductions\ResultsImported;
use App\Support\Deductions\CollectionNotifier;
use App\Support\Deductions\DeductionCalendar;
use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Reminds a bank's collection staff of batches still waiting for them (B-5.4 «آخر موعد للإغلاق»):
 * sent at least a day ago and not approved. Each batch is reminded at most once per Tripoli day,
 * so a re-run the same day sends nothing.
 */
class RemindDeductionBatches
{
    use AsAction;

    public string $commandSignature = 'deductions:remind-batches';

    public string $commandDescription = 'Remind bank collection staff of deduction batches waiting for results or approval.';

    public function handle(): int
    {
        $today = DeductionCalendar::today();
        $reminded = 0;

        DeductionBatch::query()->with('bank')
            ->whereIn('status', [Exported::$name, ResultsImported::$name, Reconciled::$name])
            ->where('exported_at', '<=', now()->subDay())
            ->where(fn ($query) => $query->whereNull('reminded_at')->orWhere('reminded_at', '<', $today->utc()))
            ->lazyById(100)
            ->each(function (DeductionBatch $batch) use (&$reminded): void {
                CollectionNotifier::bank($batch->bank, CollectionAlert::BatchAwaitingResults, [
                    'batch' => $batch->public_id,
                    'reference' => $batch->reference,
                    'status' => $batch->status->getValue(),
                    'close_by' => DeductionCalendar::month($batch->month)->endOfMonth()->toDateString(),
                ]);
                $batch->forceFill(['reminded_at' => now()])->save();
                $reminded++;
            });

        return $reminded;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Reminded {$this->handle()} deduction batch(es).");
    }
}
