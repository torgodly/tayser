<?php

declare(strict_types=1);

use App\Actions\Deductions\ApproveDeductionBatch;
use App\Actions\Deductions\CloseDeductionMonth;
use App\Actions\Deductions\DecideDeductionDiscrepancy;
use App\Actions\Deductions\ImportDeductionResults;
use App\Actions\Deductions\MarkDeductionResults;
use App\Actions\Deductions\MarkInstallmentsPaidAtBranch;
use App\Actions\Deductions\ReconcileDeductionBatch;
use App\Actions\Transfers\ConfirmMerchantTransfer;
use App\Actions\Transfers\ExecuteMerchantTransfer;
use App\Data\Deductions\BranchPayment;
use App\Data\Deductions\ReportedDeduction;
use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Deductions\DiscrepancyDecision;
use App\Enums\Ledger\LedgerAccountCode as A;
use App\Enums\Organizations\BankIntegrationMode;
use App\Enums\Plans\PlanDuration;
use App\Models\AuditEntry;
use App\Models\DeductionBatch;
use App\Models\DeductionDiscrepancy;
use App\Models\Installment;
use App\Models\MerchantTransfer;
use App\States\Deductions\Approved;
use App\States\Plans\InstallmentPlanStatus\Completed;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\Transferred;
use App\Support\Deductions\DeductionFileColumns as C;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Collections;
use Tests\Support\Journeys;
use Tests\Support\Orders;

/**
 * GS7 at a manual bank end to end (wave 3 L5), through actions and scheduled jobs only: a partial
 * deduction recorded as failed, every job re-run on the same day changing nothing, a missed retry
 * day, a branch payment during the retry, a replacement installment failing again, then both plans
 * completed and every month transferred. The books balance and mirror each other at every step.
 */
const MANUAL_BANK_JOURNEY_JOBS = ['deductions:run-days', 'transfers:run-transfer-day', 'billing:issue-invoices', 'deductions:remind-batches', 'plans:create-missing', 'fulfilment:accrue-missing-cash-shares'];

beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->bank = Collections::bank(BankIntegrationMode::Manual);
    $this->branch = Orders::branch();
    $this->officer = Collections::collector($this->bank);
    Collections::payableAccount($this->branch, $this->bank);
    $this->ref = fn ($plan, int $sequence): string => Collections::installment($plan, $sequence)->reference;
    $this->open = fn (): DeductionBatch => $this->bank->deductionBatches()->whereIn('status', ['exported', 'results_imported'])->latest('id')->firstOrFail();
    $this->settle = function (array $results): void {
        $batch = ($this->open)();
        $marks = collect($results)->map(fn (bool $ok, string $ref) => $ok ? ReportedDeduction::success($ref) : ReportedDeduction::failure($ref, DeductionFailureReason::InsufficientBalance));
        MarkDeductionResults::run($this->officer, $batch, $marks->values()->all());
        ApproveDeductionBatch::run($this->officer, ReconcileDeductionBatch::run($this->officer, $batch));
    };
    $this->payTransfers = function (): void {
        MerchantTransfer::query()->whereBelongsTo($this->bank)->get()
            ->filter(fn (MerchantTransfer $transfer): bool => $transfer->status->isExecutable())
            ->each(fn (MerchantTransfer $transfer) => ConfirmMerchantTransfer::run($this->officer, ExecuteMerchantTransfer::run($this->officer, $transfer), "JMH-ST-{$transfer->id}"));
    };
    $this->fingerprint = fn (): array => collect(['deduction_batches', 'deduction_attempts', 'journal_entries', 'merchant_transfers', 'share_accruals', 'installments', 'tayser_invoices', (new AuditEntry)->getTable()])
        ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])->all();
});

it('collects two plans at a manual bank through partial, missed, branch-paid and replacement failures, and reconciles', function (): void {
    Journeys::day('2026-10-10 12:00');
    $headphones = Orders::headphones($this->branch);
    $amina = Collections::planOver(PlanDuration::ThreeMonths, Collections::customer($this->bank), $this->branch, $headphones);
    $salem = Collections::planOver(PlanDuration::ThreeMonths, Collections::customer($this->bank), $this->branch, $headphones);
    $amount = Collections::installment($salem, 1)->amount;

    // 25 October: the file comes back with سالم's installment only partly deducted (R4.2).
    Journeys::day('2026-10-25 06:10', 'deductions:run-days');
    $file = implode(',', [C::INSTALLMENT, C::ACCOUNT, C::DEDUCTED_AMOUNT])."\n"
        .implode(',', [($this->ref)($amina, 1), $amina->customer->account_number, number_format($amount / 1000, 2, '.', '')])."\n"
        .implode(',', [($this->ref)($salem, 1), $salem->customer->account_number, '10.00'])."\n";
    ImportDeductionResults::run($this->officer, ($this->open)(), UploadedFile::fake()->createWithContent('results.csv', $file));
    DecideDeductionDiscrepancy::run($this->officer, DeductionDiscrepancy::query()->sole(), DiscrepancyDecision::RecordFailed);
    ApproveDeductionBatch::run($this->officer, ReconcileDeductionBatch::run($this->officer, ($this->open)()));

    // Every job re-run on the same day changes nothing.
    Journeys::day('2026-10-25 12:00', ...MANUAL_BANK_JOURNEY_JOBS);
    $before = ($this->fingerprint)();
    Journeys::day('2026-10-25 13:00', ...MANUAL_BANK_JOURNEY_JOBS, ...MANUAL_BANK_JOURNEY_JOBS);
    expect(($this->fingerprint)())->toBe($before)
        ->and(Journeys::accountBalance($this->branch->merchant, A::ReceivableFromBank))->toBe($amount)
        ->and(Journeys::mirrorBreaks())->toBe([]);

    // The 28th is missed; the 29th sends October's retry, and سالم pays at a branch meanwhile.
    Journeys::day('2026-10-29 06:10', ...MANUAL_BANK_JOURNEY_JOBS);
    $retry = Collections::batch($this->bank, DeductionBatch::RETRY_ATTEMPT);
    expect($retry->month->format('Y-m'))->toBe('2026-10');
    MarkInstallmentsPaidAtBranch::run($this->officer, $this->bank, [new BranchPayment(Collections::installment($salem, 1), 'RC-7781')]);
    expect($retry->refresh()->status)->toBeInstanceOf(Approved::class);
    CloseDeductionMonth::run($this->officer, $this->bank, CarbonImmutable::create(2026, 10, 1));

    Journeys::day('2026-11-01 07:10', ...MANUAL_BANK_JOURNEY_JOBS);
    ($this->payTransfers)();

    // November: سالم fails twice and the month moves to the end (January).
    Journeys::day('2026-11-25 06:10', ...MANUAL_BANK_JOURNEY_JOBS);
    ($this->settle)([($this->ref)($amina, 2) => true, ($this->ref)($salem, 2) => false]);
    Journeys::day('2026-11-28 06:10', ...MANUAL_BANK_JOURNEY_JOBS);
    ($this->settle)([($this->ref)($salem, 2) => false]);

    Journeys::day('2026-12-01 07:10', ...MANUAL_BANK_JOURNEY_JOBS);
    ($this->payTransfers)();
    Journeys::day('2026-12-25 06:10', ...MANUAL_BANK_JOURNEY_JOBS);
    ($this->settle)([($this->ref)($amina, 3) => true, ($this->ref)($salem, 3) => true]);
    Journeys::day('2026-12-28 06:10', ...MANUAL_BANK_JOURNEY_JOBS);

    // January: the replacement fails twice too and moves to February (posted once, H2).
    Journeys::day('2027-01-01 07:10', ...MANUAL_BANK_JOURNEY_JOBS);
    ($this->payTransfers)();
    Journeys::day('2027-01-25 06:10', ...MANUAL_BANK_JOURNEY_JOBS);
    ($this->settle)([($this->ref)($salem, 4) => false]);
    Journeys::day('2027-01-28 06:10', ...MANUAL_BANK_JOURNEY_JOBS);
    ($this->settle)([($this->ref)($salem, 4) => false]);
    expect(Journeys::mirrorBreaks())->toBe([])
        ->and(Journeys::balanceOf($salem->customer, A::OverdueCustomerReceivables))->toBe($amount);

    Journeys::day('2027-02-01 07:10', ...MANUAL_BANK_JOURNEY_JOBS);
    Journeys::day('2027-02-25 06:10', ...MANUAL_BANK_JOURNEY_JOBS);
    ($this->settle)([($this->ref)($salem, 5) => true]);
    Journeys::day('2027-03-01 07:10', ...MANUAL_BANK_JOURNEY_JOBS);
    ($this->payTransfers)();

    $moved = Installment::query()->whereState('status', MovedToEnd::class)->orderBy('id')->get();
    expect($amina->refresh()->status)->toBeInstanceOf(Completed::class)
        ->and($salem->refresh()->status)->toBeInstanceOf(Completed::class)
        ->and($moved->map(fn (Installment $i): string => $i->installment_plan_id === $salem->id ? (string) $i->sequence : 'other')->all())->toBe(['2', '4'])
        ->and(Installment::query()->whereState('status', Transferred::class)->count())->toBe(6)
        ->and((int) MerchantTransfer::query()->sum('amount'))->toBe(6 * $amount)
        ->and(Journeys::booksBalance('merchant', 'bank', 'tayser'))->toBeTrue()
        ->and(Journeys::balanceOf($salem->customer, A::CustomerReceivables, A::OverdueCustomerReceivables))->toBe(0)
        ->and(Journeys::balanceOf($amina->customer, A::CustomerReceivables, A::OverdueCustomerReceivables))->toBe(0)
        ->and(Journeys::accountBalance($this->bank, A::InstallmentsInArrears))->toBe(0)
        ->and(Journeys::accountBalance($this->bank, A::DeductionClearing))->toBe(0)
        ->and(Journeys::accountBalance($this->bank, A::BranchCash))->toBe($amount)
        ->and(Journeys::accountBalance($this->branch->merchant, A::ReceivableFromBank))->toBe(0)
        ->and(Journeys::accountBalance($this->branch->merchant, A::UnearnedSales))->toBe(0);
});
