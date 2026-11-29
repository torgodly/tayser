<?php

declare(strict_types=1);

use App\Actions\Deductions\ApproveDeductionBatch;
use App\Actions\Deductions\CloseDeductionMonth;
use App\Actions\Deductions\MarkDeductionResults;
use App\Actions\Deductions\MarkInstallmentsPaidAtBranch;
use App\Actions\Deductions\MoveInstallmentToEnd;
use App\Actions\Deductions\ReconcileDeductionBatch;
use App\Data\Deductions\BranchPayment;
use App\Data\Deductions\ReportedDeduction;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Ledger\LedgerAccountCode as A;
use App\Enums\Organizations\BankIntegrationMode;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\States\Deductions\Approved;
use App\States\Plans\InstallmentStatus\Deducted;
use App\States\Plans\InstallmentStatus\PendingBankConfirmation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Collections;
use Tests\Support\Journeys;
use Tests\Support\Orders;

/**
 * H1 (wave 3 review): paying an installment at a branch, or moving it to the end, while its retry
 * sits in a manual bank's unsettled batch. Once the bank answered the retry, both are refused (the
 * money may already have been taken); before that, the attempt leaves the batch, and a batch left
 * empty settles at once so the month can close.
 */
beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->bank = Collections::bank(BankIntegrationMode::Manual);
    $this->branch = Orders::branch();
    $this->officer = Collections::collector($this->bank);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $this->plan = Collections::plan(Collections::customer($this->bank), $this->branch, Orders::headphones($this->branch));
    $this->installment = Collections::installment($this->plan, 1);

    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
    $first = Collections::batch($this->bank);
    MarkDeductionResults::run($this->officer, $first, [ReportedDeduction::failure($this->installment->reference, DeductionFailureReason::InsufficientBalance)]);
    ApproveDeductionBatch::run($this->officer, ReconcileDeductionBatch::run($this->officer, $first));

    $this->travelTo(Collections::at('2026-10-28 06:10'));
    $this->artisan('deductions:run-days');
    $this->retry = Collections::batch($this->bank, DeductionBatch::RETRY_ATTEMPT);
});

it('refuses a branch payment or a move once the bank answered the retry, and still approves the retry batch (scenario A)', function (): void {
    expect($this->installment->refresh()->status)->toBeInstanceOf(PendingBankConfirmation::class)
        ->and($this->installment->awaitsRetry())->toBeTrue();
    MarkDeductionResults::run($this->officer, $this->retry, [ReportedDeduction::success($this->installment->reference)]);

    $answered = fn (CollectionRefused $refused) => expect([$refused->reason, $refused->details])
        ->toBe([CollectionRefusalReason::RetryAlreadyAnswered, ['reference' => $this->installment->reference, 'batch' => $this->retry->reference]]);

    expect(fn () => MarkInstallmentsPaidAtBranch::run($this->officer, $this->bank, [new BranchPayment($this->installment, 'RC-1')]))->toThrow($answered)
        ->and(fn () => MoveInstallmentToEnd::run($this->officer, $this->bank, $this->installment))->toThrow($answered)
        ->and($this->retry->attempts()->count())->toBe(1);

    ApproveDeductionBatch::run($this->officer, ReconcileDeductionBatch::run($this->officer, $this->retry));

    expect($this->installment->refresh()->status)->toBeInstanceOf(Deducted::class)
        ->and(Installment::query()->count())->toBe(12) // charged once: no replacement, no branch payment
        ->and(Journeys::accountBalance($this->bank, A::DeductionClearing))->toBe(-$this->installment->amount);
});

it('settles a retry batch the branch payment left empty, so the month closes (scenario B, N2)', function (): void {
    MarkInstallmentsPaidAtBranch::run($this->officer, $this->bank, [new BranchPayment($this->installment, 'RC-7781')]);
    $retry = $this->retry->refresh();

    expect($retry->attempts()->count())->toBe(0)
        ->and($retry->status)->toBeInstanceOf(Approved::class)
        ->and([$retry->expected_count, $retry->expected_amount, $retry->succeeded_count, $retry->failed_count])->toBe([0, 0, 0, 0])
        ->and($this->installment->refresh()->status)->toBeInstanceOf(Deducted::class);

    $close = CloseDeductionMonth::run($this->officer, $this->bank, CarbonImmutable::create(2026, 10, 1));

    // N2: cash over the bank's counter is not taken from the customer's account (2201).
    expect($close->succeeded_count)->toBe(1)
        ->and(Journeys::accountBalance($this->bank, A::BranchCash))->toBe($this->installment->amount)
        ->and(Journeys::accountBalance($this->bank, A::CustomerAccounts))->toBe(0)
        ->and(Journeys::accountBalance($this->bank, A::DeductionClearing))->toBe(-$this->installment->amount)
        ->and(Journeys::booksBalance('merchant', 'bank'))->toBeTrue();
});

it('moves an unanswered retry to the end and settles the emptied batch', function (): void {
    $replacement = MoveInstallmentToEnd::run($this->officer, $this->bank, $this->installment);

    expect($replacement->sequence)->toBe(13)
        ->and($this->retry->refresh()->status)->toBeInstanceOf(Approved::class)
        ->and(CloseDeductionMonth::run($this->officer, $this->bank, CarbonImmutable::create(2026, 10, 1))->failed_count)->toBe(1);
});

it('skips an attempt whose installment no longer waits for it when approving', function (): void {
    MarkDeductionResults::run($this->officer, $this->retry, [ReportedDeduction::success($this->installment->reference)]);
    $reconciled = ReconcileDeductionBatch::run($this->officer, $this->retry);
    Installment::query()->whereKey($this->installment->id)->update(['status' => Deducted::$name, 'deduction_method' => 'branch']);

    expect(ApproveDeductionBatch::run($this->officer, $reconciled)->status)->toBeInstanceOf(Approved::class)
        ->and($this->installment->refresh()->status)->toBeInstanceOf(Deducted::class)
        ->and($this->installment->attempts)->toBe(1);
});
