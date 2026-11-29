<?php

declare(strict_types=1);

use App\Actions\Deductions\ApproveDeductionBatch;
use App\Actions\Deductions\DecideDeductionDiscrepancy;
use App\Actions\Deductions\ImportDeductionResults;
use App\Actions\Deductions\MarkDeductionResults;
use App\Actions\Deductions\ReconcileDeductionBatch;
use App\Data\Deductions\ReportedDeduction;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Deductions\DeductionResult;
use App\Enums\Deductions\DiscrepancyDecision;
use App\Enums\Deductions\DiscrepancyKind;
use App\Enums\Governance\AuditEvent;
use App\Enums\Organizations\BankIntegrationMode;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\AuditEntry;
use App\Models\DeductionDiscrepancy;
use App\States\Deductions\Exported;
use App\States\Deductions\ResultsImported;
use App\States\Plans\InstallmentStatus\Deducted;
use App\Support\Deductions\DeductionFileColumns as C;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Collections;
use Tests\Support\Orders;

/**
 * M3 and L2 (wave 3 review): a corrected results file can replace a recorded result, with a
 * reason, audited and only before approval; a dashboard mark never silently overwrites one; a file
 * that matches nothing new in the batch (wrong bank or month, or a repeat) changes nothing.
 */
beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->bank = Collections::bank(BankIntegrationMode::Manual);
    $this->branch = Orders::branch();
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $headphones = Orders::headphones($this->branch);
    $this->plans = collect(range(1, 2))->map(fn (): mixed => Collections::plan(Collections::customer($this->bank), $this->branch, $headphones));
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
    $this->batch = Collections::batch($this->bank);
    $this->officer = Collections::collector($this->bank);
    [$this->a, $this->b] = $this->plans->map(fn ($plan): array => [Collections::installment($plan, 1)->reference, (string) $plan->customer->account_number])->all();
    $this->upload = function (array $lines): UploadedFile {
        $csv = implode(',', [C::INSTALLMENT, C::ACCOUNT, C::DEDUCTED_AMOUNT, C::DEDUCTED_ON, C::REASON])."\n";

        foreach ($lines as $line) {
            $csv .= implode(',', $line)."\n";
        }

        return UploadedFile::fake()->createWithContent('results.csv', $csv);
    };
});

it('replaces a recorded result from a corrected file with a reason, audited, then approves', function (): void {
    ImportDeductionResults::run($this->officer, $this->batch, ($this->upload)([[...$this->a, '32.00', '2026-10-25', ''], [...$this->b, '0', '2026-10-25', '']]));
    ReconcileDeductionBatch::run($this->officer, $this->batch);

    $tally = ImportDeductionResults::run($this->officer, $this->batch, ($this->upload)([[...$this->b, '32.00', '2026-10-26', '']]));
    $duplicate = DeductionDiscrepancy::query()->sole();

    expect($tally)->toMatchArray(['rows' => 1, 'duplicate' => 1])
        ->and($duplicate->kind)->toBe(DiscrepancyKind::Duplicate)
        ->and($this->batch->refresh()->status)->toBeInstanceOf(ResultsImported::class)
        ->and(fn () => DecideDeductionDiscrepancy::run($this->officer, $duplicate, DiscrepancyDecision::ReplaceResult, ' '))
        ->toThrow(fn (CollectionRefused $refused) => expect($refused->reason)->toBe(CollectionRefusalReason::CorrectionReasonRequired));

    DecideDeductionDiscrepancy::run($this->officer, $duplicate, DiscrepancyDecision::ReplaceResult, 'The bank sent a corrected file for the 26th');
    $correction = AuditEntry::query()->where('event', AuditEvent::DeductionResultCorrected->value)->sole();

    expect($duplicate->refresh()->decision_note)->toBe('The bank sent a corrected file for the 26th')
        ->and($correction->properties['before'])->toMatchArray(['result' => DeductionResult::Failed->value, 'reported_amount' => 0])
        ->and($correction->properties['after'])->toMatchArray(['result' => DeductionResult::Success->value, 'reported_amount' => 32_000]);

    $approved = ApproveDeductionBatch::run($this->officer, ReconcileDeductionBatch::run($this->officer, $this->batch));

    expect([$approved->succeeded_count, $approved->failed_count])->toBe([2, 0])
        ->and(Collections::installment($this->plans[1], 1)->status)->toBeInstanceOf(Deducted::class)
        ->and(fn () => ImportDeductionResults::run($this->officer, $this->batch, ($this->upload)([[...$this->b, '0', '2026-10-27', '']])))
        ->toThrow(fn (CollectionRefused $refused) => expect($refused->reason)->toBe(CollectionRefusalReason::WrongStep));
});

it('refuses a mark that would overwrite a result unless it is a correction with a reason', function (): void {
    MarkDeductionResults::run($this->officer, $this->batch, [ReportedDeduction::failure($this->a[0], DeductionFailureReason::InsufficientBalance)]);

    expect(fn () => MarkDeductionResults::run($this->officer, $this->batch, [ReportedDeduction::success($this->a[0])]))
        ->toThrow(fn (CollectionRefused $refused) => expect([$refused->reason, $refused->details])->toBe([CollectionRefusalReason::ResultAlreadyRecorded, ['reference' => $this->a[0]]]))
        ->and($this->batch->attempts()->whereNotNull('result')->sole()->result)->toBe(DeductionResult::Failed);

    MarkDeductionResults::run($this->officer, $this->batch, [ReportedDeduction::success($this->a[0])], 'Marked on the wrong row');

    $correction = AuditEntry::query()->where('event', AuditEvent::DeductionResultCorrected->value)->sole();
    expect($this->batch->attempts()->whereNotNull('result')->sole()->result)->toBe(DeductionResult::Success)
        ->and($correction->properties['reason'])->toBe('Marked on the wrong row')
        ->and($correction->properties['before']['marks'][0])->toMatchArray(['installment' => $this->a[0], 'result' => DeductionResult::Failed->value]);
});

it('refuses a file with no row matching the batch, or the same file again, changing nothing (L2)', function (): void {
    $refusedFor = fn (CollectionRefused $refused) => expect([$refused->reason, $refused->details])->toBe([CollectionRefusalReason::NoRowMatchesBatch, ['batch' => $this->batch->reference]]);

    expect(fn () => ImportDeductionResults::run($this->officer, $this->batch, ($this->upload)([['INS-99999-01', '001299999999', '32.00', '2026-10-25', '']])))->toThrow($refusedFor)
        ->and($this->batch->refresh()->status)->toBeInstanceOf(Exported::class)
        ->and(DeductionDiscrepancy::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles("deductions/{$this->batch->public_id}"))->toHaveCount(1); // the deduction file only

    $file = [[...$this->a, '32.00', '2026-10-25', ''], [...$this->b, '0', '2026-10-25', '']];
    ImportDeductionResults::run($this->officer, $this->batch, ($this->upload)($file));

    expect(fn () => ImportDeductionResults::run($this->officer, $this->batch, ($this->upload)($file)))->toThrow($refusedFor)
        ->and(DeductionDiscrepancy::query()->count())->toBe(0)
        ->and($this->batch->refresh()->status)->toBeInstanceOf(ResultsImported::class);
});
