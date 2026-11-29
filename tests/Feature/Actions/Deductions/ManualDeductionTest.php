<?php

declare(strict_types=1);

use App\Actions\Deductions\ApproveDeductionBatch;
use App\Actions\Deductions\DecideDeductionDiscrepancy;
use App\Actions\Deductions\DownloadDeductionFile;
use App\Actions\Deductions\ImportDeductionResults;
use App\Actions\Deductions\MarkDeductionResults;
use App\Actions\Deductions\ReconcileDeductionBatch;
use App\Contracts\Customers\DeductionActivity;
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
use App\States\Deductions\Approved;
use App\States\Deductions\Exported;
use App\States\Deductions\Reconciled;
use App\States\Deductions\ResultsImported;
use App\States\Plans\InstallmentStatus\Deducted;
use App\States\Plans\InstallmentStatus\PendingBankConfirmation;
use App\States\Plans\InstallmentStatus\Retrying;
use App\Support\Deductions\DeductionFileColumns as C;
use App\Support\Deductions\DeductionResultsFile;
use App\Support\Deductions\DeductionResultsSheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\Collections;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->bank = Collections::bank(BankIntegrationMode::Manual);
    $this->branch = Orders::branch();
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $headphones = Orders::headphones($this->branch);
    $this->plans = collect(range(1, 3))->map(fn (): mixed => Collections::plan(Collections::customer($this->bank), $this->branch, $headphones));
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
    $this->batch = Collections::batch($this->bank);
    $this->officer = Collections::collector($this->bank);
    $this->rows = $this->plans->map(fn ($plan): array => [Collections::installment($plan, 1)->reference, (string) $plan->customer->account_number]);
    $this->upload = function (array $lines): UploadedFile {
        $csv = implode(',', [C::INSTALLMENT, C::ACCOUNT, C::DEDUCTED_AMOUNT, C::DEDUCTED_ON, C::REASON])."\n";

        foreach ($lines as $line) {
            $csv .= implode(',', $line)."\n";
        }

        return UploadedFile::fake()->createWithContent('results.csv', $csv);
    };
});

it('sends the month as an Excel file and never marks anything paid until the bank confirms (R3.2, R3.3)', function (): void {
    expect($this->batch->status)->toBeInstanceOf(Exported::class)
        ->and(Storage::disk('local')->exists((string) $this->batch->export_path))->toBeTrue()
        ->and(Collections::installment($this->plans[0], 1)->status)->toBeInstanceOf(PendingBankConfirmation::class)
        ->and(app(DeductionActivity::class)->isRunningFor($this->plans[0]->customer))->toBeTrue();

    $path = DownloadDeductionFile::run($this->officer, $this->batch);
    $rows = Excel::toArray(new DeductionResultsSheet, $path, 'local')[0];

    expect($rows)->toHaveCount(3)
        ->and($rows[0][C::INSTALLMENT])->toBe($this->rows[0][0])
        ->and(DeductionResultsFile::dirham($rows[0][C::AMOUNT]))->toBe(32_000)
        ->and($rows[0][C::MERCHANT])->toBe('الريادة للإلكترونيات')
        ->and(AuditEntry::query()->where('event', AuditEvent::DeductionFileExported->value)->count())->toBe(1);
});

it('matches a results file, holds discrepancies for a decision, then approves (B-5.2, GS7-01)', function (): void {
    [[$ok, $okAccount], [$partial, $partialAccount], [$zero, $zeroAccount]] = $this->rows->all();
    $tally = ImportDeductionResults::run($this->officer, $this->batch, ($this->upload)([
        [$ok, $okAccount, '32.00', '2026-10-25', ''],
        [$partial, $partialAccount, '20.00', '2026-10-25', ''],
        [$zero, $zeroAccount, '0', '2026-10-25', 'salary_not_received'],
        [$ok, $okAccount, '32.00', '2026-10-25', ''],
        ['INS-99999-01', '001299999999', '32.00', '2026-10-25', ''],
    ]));

    expect($tally)->toMatchArray(['rows' => 5, 'matched' => 2, 'partial' => 1, 'duplicate' => 1, 'unknown' => 1])
        ->and($this->batch->refresh()->status)->toBeInstanceOf(ResultsImported::class)
        ->and(fn () => ReconcileDeductionBatch::run($this->officer, $this->batch))
        ->toThrow(fn (CollectionRefused $refused) => expect($refused->reason)->toBe(CollectionRefusalReason::DiscrepanciesUndecided));

    $discrepancies = $this->batch->discrepancies()->get()->keyBy(fn (DeductionDiscrepancy $d): string => $d->kind->value);
    expect(fn () => DecideDeductionDiscrepancy::run($this->officer, $discrepancies['unknown'], DiscrepancyDecision::RecordDeducted))->toThrow(CollectionRefused::class);
    DecideDeductionDiscrepancy::run($this->officer, $discrepancies['partial'], DiscrepancyDecision::RecordFailed);
    DecideDeductionDiscrepancy::run($this->officer, $discrepancies['unknown'], DiscrepancyDecision::Exclude);
    DecideDeductionDiscrepancy::run($this->officer, $discrepancies['duplicate'], DiscrepancyDecision::Exclude);

    $reconciled = ReconcileDeductionBatch::run($this->officer, $this->batch);
    expect($reconciled->status)->toBeInstanceOf(Reconciled::class)
        ->and($reconciled->succeeded_count)->toBe(1)
        ->and($reconciled->failed_count)->toBe(2);

    $approved = ApproveDeductionBatch::run($this->officer, $reconciled);

    expect($approved->status)->toBeInstanceOf(Approved::class)
        ->and($approved->approved_by_id)->toBe($this->officer->id)
        ->and(Collections::installment($this->plans[0], 1)->status)->toBeInstanceOf(Deducted::class)
        ->and(Collections::installment($this->plans[1], 1)->status)->toBeInstanceOf(Retrying::class)
        ->and(Collections::installment($this->plans[2], 1)->status)->toBeInstanceOf(Retrying::class)
        ->and($approved->attempts()->where('result', DeductionResult::PartialAsFailed)->value('reason'))->toBe(DeductionFailureReason::PartialDeduction)
        ->and(app(DeductionActivity::class)->isRunningFor($this->plans[0]->customer))->toBeFalse()
        ->and(fn () => ApproveDeductionBatch::run($this->officer, $approved))->toThrow(CollectionRefused::class);
});

it('refuses an unreadable file or one without the template columns before matching anything (B5-04)', function (string $content): void {
    expect(fn () => ImportDeductionResults::run($this->officer, $this->batch, UploadedFile::fake()->createWithContent('results.csv', $content)))
        ->toThrow(fn (CollectionRefused $refused) => expect($refused->reason)->toBe(CollectionRefusalReason::InvalidFile));

    expect($this->batch->refresh()->status)->toBeInstanceOf(Exported::class)
        ->and(DeductionDiscrepancy::query()->count())->toBe(0);
})->with([
    'columns changed' => ["رقم,مبلغ\nINS-1,32\n"],
    'no rows' => [C::INSTALLMENT.','.C::ACCOUNT.','.C::DEDUCTED_AMOUNT."\n"],
]);

it('lets the officer mark results one by one or in bulk, refusing unknown installments (R3.2)', function (): void {
    [[$first], [$second], [$third]] = $this->rows->all();

    expect(fn () => MarkDeductionResults::run($this->officer, $this->batch, [ReportedDeduction::success('INS-00000-01')]))
        ->toThrow(fn (CollectionRefused $refused) => expect($refused->reason)->toBe(CollectionRefusalReason::UnknownInstallment));

    MarkDeductionResults::run($this->officer, $this->batch, [
        ReportedDeduction::success($first),
        ReportedDeduction::failure($second, DeductionFailureReason::AccountHold),
    ]);
    expect(fn () => ReconcileDeductionBatch::run($this->officer, $this->batch))
        ->toThrow(fn (CollectionRefused $refused) => expect($refused->details)->toBe(['count' => 1]));

    MarkDeductionResults::run($this->officer, $this->batch, [ReportedDeduction::success($third)]);
    ApproveDeductionBatch::run($this->officer, ReconcileDeductionBatch::run($this->officer, $this->batch));

    expect(Collections::installment($this->plans[1], 1)->status)->toBeInstanceOf(Retrying::class)
        ->and(AuditEntry::query()->where('event', AuditEvent::DeductionResultsMarked->value)->count())->toBe(2)
        ->and(fn () => MarkDeductionResults::run($this->officer, $this->batch, [ReportedDeduction::success($first)]))->toThrow(CollectionRefused::class);
});

it('refuses approving before reconciling and marking with nothing', function (): void {
    expect(fn () => ApproveDeductionBatch::run($this->officer, $this->batch))->toThrow(CollectionRefused::class)
        ->and(fn () => MarkDeductionResults::run($this->officer, $this->batch, []))->toThrow(InvalidArgumentException::class)
        ->and(DiscrepancyKind::Partial->allowedDecisions())->toContain(DiscrepancyDecision::RecordFailed);
});
