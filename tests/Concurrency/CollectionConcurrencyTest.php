<?php

declare(strict_types=1);

use App\Actions\Deductions\ApproveDeductionBatch;
use App\Actions\Deductions\MarkDeductionResults;
use App\Actions\Deductions\ReconcileDeductionBatch;
use App\Actions\Deductions\RunDeductionDays;
use App\Actions\Plans\CreateInstallmentPlan;
use App\Actions\Transfers\ConfirmMerchantTransfer;
use App\Actions\Transfers\ExecuteMerchantTransfer;
use App\Actions\Transfers\PrepareMerchantTransfers;
use App\Data\Deductions\ReportedDeduction;
use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Organizations\BankIntegrationMode;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\JournalEntry;
use App\Models\MerchantTransfer;
use App\Models\Order;
use App\Models\ShareAccrual;
use App\States\Plans\InstallmentStatus\PendingBankConfirmation;
use App\States\Transfers\MerchantTransferStatus\Received;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Collections;
use Tests\Support\Concurrency;
use Tests\Support\Orders;

/**
 * Wave 3 review races (M4, L1) on PostgreSQL: plan creation, a manual bank's approval against the
 * retry-day job, two confirmations of one transfer, and two runs preparing the same transfers.
 */
beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->branch = Orders::branch();
    $this->headphones = Orders::headphones($this->branch, 20);
    $this->october = CarbonImmutable::create(2026, 10, 1);
});

it('creates one plan when three creations of it race', function (): void {
    $bank = Collections::bank();
    $order = Order::factory()->delivered()->for(Collections::customer($bank))->create();

    $outcomes = Concurrency::race(array_fill(0, 3, fn () => CreateInstallmentPlan::run($order)));

    expect($outcomes)->toBe(array_fill(0, 3, Concurrency::OK))
        ->and(InstallmentPlan::query()->count())->toBe(1)
        ->and(Installment::query()->count())->toBe(12);
});

it('lets a batch approval and the retry-day job race without a deadlock, sending the retry once', function (): void {
    $bank = Collections::bank(BankIntegrationMode::Manual);
    $officer = Collections::collector($bank);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $plans = collect(range(1, 3))->map(fn (): mixed => Collections::plan(Collections::customer($bank), $this->branch, $this->headphones));
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    RunDeductionDays::run();
    $first = Collections::batch($bank);
    MarkDeductionResults::run($officer, $first, $plans->map(fn ($plan) => ReportedDeduction::failure(Collections::installment($plan, 1)->reference, DeductionFailureReason::InsufficientBalance))->all());
    $reconciled = ReconcileDeductionBatch::run($officer, $first);
    $this->travelTo(Collections::at('2026-10-28 06:10'));

    $outcomes = Concurrency::race([
        fn () => ApproveDeductionBatch::run($officer, $reconciled),
        fn () => RunDeductionDays::run(),
    ]);
    RunDeductionDays::run();
    RunDeductionDays::run();

    $retry = Collections::batch($bank, DeductionBatch::RETRY_ATTEMPT);
    expect($outcomes)->toBe([Concurrency::OK, Concurrency::OK])
        ->and($bank->deductionBatches()->where('attempt_no', DeductionBatch::RETRY_ATTEMPT)->count())->toBe(1)
        ->and($retry->attempts()->count())->toBe(3)
        ->and($plans->every(fn ($plan): bool => Collections::installment($plan, 1)->status instanceof PendingBankConfirmation))->toBeTrue();
});

it('settles a transfer once when two officers confirm it at the same time', function (): void {
    [$bank, $transfer] = monthOfTransfers($this, BankIntegrationMode::Manual);
    $officer = Collections::collector($bank);
    $sent = ExecuteMerchantTransfer::run($officer, $transfer);

    $outcomes = Concurrency::race([
        fn () => ConfirmMerchantTransfer::run($officer, $sent, 'JMH-ST-1'),
        fn () => ConfirmMerchantTransfer::run(Collections::collector($bank), $sent, 'JMH-ST-2'),
    ]);

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and(collect($outcomes)->filter(fn (string $outcome): bool => $outcome === Concurrency::OK))->toHaveCount(1)
        ->and(collect($outcomes)->reject(fn (string $outcome): bool => $outcome === Concurrency::OK)->first())->toContain('wrong_step')
        ->and($transfer->refresh()->status)->toBeInstanceOf(Received::class)
        ->and(JournalEntry::query()->where('event_type', LedgerEventType::TransferToMerchant)->count())->toBe(2)
        ->and(ShareAccrual::query()->count())->toBe(2);
});

it('prepares one transfer per merchant when two runs race (L1)', function (): void {
    [$bank] = monthOfTransfers($this, BankIntegrationMode::Api, prepare: false);

    $outcomes = Concurrency::race([
        fn () => PrepareMerchantTransfers::run($bank, $this->october),
        fn () => PrepareMerchantTransfers::run($bank, $this->october),
    ]);

    expect($outcomes)->toBe([Concurrency::OK, Concurrency::OK])
        ->and(MerchantTransfer::query()->count())->toBe(1)
        ->and(MerchantTransfer::query()->sole()->installment_count)->toBe(2);
});

/**
 * Two customers' October installments collected, and (unless told not to) the month's transfer.
 *
 * @return array{0: Bank, 1?: MerchantTransfer}
 */
function monthOfTransfers(mixed $test, BankIntegrationMode $mode, bool $prepare = true): array
{
    $bank = Collections::bank($mode);
    Collections::payableAccount($test->branch, $bank);
    $test->travelTo(Collections::at('2026-10-10 12:00'));
    $plans = collect(range(1, 2))->map(fn (): mixed => Collections::plan(Collections::customer($bank), $test->branch, $test->headphones));
    $test->travelTo(Collections::at('2026-10-25 06:10'));
    RunDeductionDays::run();

    if ($mode === BankIntegrationMode::Manual) {
        $officer = Collections::collector($bank);
        $batch = Collections::batch($bank);
        MarkDeductionResults::run($officer, $batch, $plans->map(fn ($plan) => ReportedDeduction::success(Collections::installment($plan, 1)->reference))->all());
        ApproveDeductionBatch::run($officer, ReconcileDeductionBatch::run($officer, $batch));
    }

    $test->travelTo(Collections::at('2026-11-01 07:00'));

    return $prepare ? [$bank, PrepareMerchantTransfers::run($bank, $test->october)->sole()] : [$bank];
}
