<?php

declare(strict_types=1);

use App\Actions\Deductions\ApproveDeductionBatch;
use App\Actions\Deductions\MarkDeductionResults;
use App\Actions\Deductions\ReconcileDeductionBatch;
use App\Actions\Transfers\ConfirmMerchantTransfer;
use App\Actions\Transfers\ExecuteMerchantTransfer;
use App\Actions\Transfers\PrepareMerchantTransfers;
use App\Data\Deductions\ReportedDeduction;
use App\Enums\Deductions\CollectionAlert;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Organizations\BankIntegrationMode;
use App\Enums\Transfers\TransferPauseReason;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\JournalEntry;
use App\Models\MerchantTransfer;
use App\Models\ShareAccrual;
use App\Notifications\Deductions\CollectionNotification;
use App\States\Plans\InstallmentStatus\Deducted;
use App\States\Plans\InstallmentStatus\Transferred;
use App\States\Transfers\MerchantTransferStatus\Failed;
use App\States\Transfers\MerchantTransferStatus\Late;
use App\States\Transfers\MerchantTransferStatus\Paused;
use App\States\Transfers\MerchantTransferStatus\Received;
use App\States\Transfers\MerchantTransferStatus\Scheduled;
use App\States\Transfers\MerchantTransferStatus\Sent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Collections;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->phone = Orders::phone($this->branch);
    $this->october = CarbonImmutable::create(2026, 10, 1);
    $this->collect = function (BankIntegrationMode $mode, bool $failSecond = false): array {
        $bank = Collections::bank($mode);
        $this->travelTo(Collections::at('2026-10-10 12:00'));
        $plans = [Collections::plan(Collections::customer($bank), $this->branch, $this->phone), Collections::plan(Collections::customer($bank), $this->branch, $this->phone)];

        if ($failSecond) {
            Collections::api()->failNext(Collections::installment($plans[1], 1)->reference);
        }

        $this->travelTo(Collections::at('2026-10-25 06:10'));
        $this->artisan('deductions:run-days');

        return [$bank, $plans];
    };
});

it('pays only the deducted installments on the 1st through an API bank, posts it and accrues the share (Changelog 3.2, R5.1)', function (): void {
    [$bank, $plans] = ($this->collect)(BankIntegrationMode::Api, failSecond: true);
    Collections::payableAccount($this->branch, $bank);

    $this->travelTo(Collections::at('2026-11-01 07:10'));
    $this->artisan('transfers:run-transfer-day')->assertSuccessful();
    $this->artisan('transfers:run-transfer-day')->assertSuccessful();

    $transfer = MerchantTransfer::query()->sole();
    $paid = Collections::installment($plans[0], 1);

    expect($transfer->status)->toBeInstanceOf(Received::class)
        ->and($transfer->amount)->toBe(375_000)
        ->and($transfer->installment_count)->toBe(1)
        ->and($transfer->scheduled_on->toDateString())->toBe('2026-11-01')
        ->and($transfer->bank_reference)->toBe('API-'.$transfer->reference())
        ->and($paid->status)->toBeInstanceOf(Transferred::class)
        ->and(Collections::installment($plans[1], 1)->merchant_transfer_id)->toBeNull()
        ->and(JournalEntry::query()->whereMorphedTo('source', $transfer)->where('event_type', LedgerEventType::TransferToMerchant)->count())->toBe(2)
        ->and(ShareAccrual::query()->whereMorphedTo('source', $paid)->sole()->share_amount)->toBe(62_500)
        ->and(ShareAccrual::query()->count())->toBe(1);
    Notification::assertSentTo($this->owner, CollectionNotification::class, fn (CollectionNotification $n): bool => $n->alert === CollectionAlert::TransferReceived);
});

it('pauses a transfer while the store has no confirmed account, shows the reason and resumes (GS8-02)', function (): void {
    [$bank] = ($this->collect)(BankIntegrationMode::Api);
    $this->travelTo(Collections::at('2026-11-01 07:10'));
    $this->artisan('transfers:run-transfer-day');

    $transfer = MerchantTransfer::query()->sole();
    expect($transfer->status)->toBeInstanceOf(Paused::class)
        ->and($transfer->paused_reason)->toBe(TransferPauseReason::NoConfirmedAccount)
        ->and(fn () => ExecuteMerchantTransfer::run(Collections::collector($bank), $transfer))
        ->toThrow(fn (CollectionRefused $refused) => expect($refused->reason)->toBe(CollectionRefusalReason::TransferPaused));
    Notification::assertSentTo($this->owner, CollectionNotification::class, fn (CollectionNotification $n): bool => $n->alert === CollectionAlert::TransferPaused);

    Collections::payableAccount($this->branch, $bank);
    $this->travelTo(Collections::at('2026-11-02 07:10'));
    $this->artisan('transfers:run-transfer-day');

    expect($transfer->refresh()->status)->toBeInstanceOf(Received::class)
        ->and($transfer->paused_reason)->toBeNull();
});

it('has a manual bank execute and then confirm with its reference; an unpaid one turns late (B-6.1, GS8-01)', function (): void {
    [$bank, $plans] = ($this->collect)(BankIntegrationMode::Manual);
    $officer = Collections::collector($bank);
    $batch = Collections::batch($bank);
    MarkDeductionResults::run($officer, $batch, array_map(fn ($plan): ReportedDeduction => ReportedDeduction::success(Collections::installment($plan, 1)->reference), $plans));
    ApproveDeductionBatch::run($officer, ReconcileDeductionBatch::run($officer, $batch));
    Collections::payableAccount($this->branch, $bank);

    $this->travelTo(Collections::at('2026-11-01 07:10'));
    $this->artisan('transfers:run-transfer-day');
    $transfer = MerchantTransfer::query()->sole();
    expect($transfer->status)->toBeInstanceOf(Scheduled::class)->and($transfer->amount)->toBe(750_000);

    $this->travelTo(Collections::at('2026-11-02 07:10'));
    $this->artisan('transfers:run-transfer-day');
    expect($transfer->refresh()->status)->toBeInstanceOf(Late::class);

    $sent = ExecuteMerchantTransfer::run($officer, $transfer);
    expect($sent->status)->toBeInstanceOf(Sent::class)
        ->and(Collections::installment($plans[0], 1)->status)->toBeInstanceOf(Deducted::class)
        ->and(fn () => ConfirmMerchantTransfer::run($officer, $sent, '  '))->toThrow(CollectionRefused::class);

    $received = ConfirmMerchantTransfer::run($officer, $sent, 'JMH-ST-20931');

    expect($received->status)->toBeInstanceOf(Received::class)
        ->and($received->bank_reference)->toBe('JMH-ST-20931')
        ->and($received->confirmed_by_id)->toBe($officer->id)
        ->and(Collections::installment($plans[1], 1)->status)->toBeInstanceOf(Transferred::class)
        ->and(fn () => ConfirmMerchantTransfer::run($officer, $received, 'X'))->toThrow(CollectionRefused::class);
});

it('leaves nothing paid when the payments system does not answer, and retries (B6-06)', function (): void {
    [$bank] = ($this->collect)(BankIntegrationMode::Api);
    Collections::payableAccount($this->branch, $bank);
    $transfer = PrepareMerchantTransfers::run($bank, $this->october)->sole();
    Collections::api()->goDown();

    $failed = ExecuteMerchantTransfer::run(Collections::collector($bank), $transfer);
    expect($failed->status)->toBeInstanceOf(Failed::class)
        ->and(JournalEntry::query()->whereMorphedTo('source', $transfer)->count())->toBe(0);

    Collections::api()->comeBack();
    expect(ExecuteMerchantTransfer::run(Collections::collector($bank), $failed)->status)->toBeInstanceOf(Received::class);
});

it('adds an installment deducted later to the open transfer, but never to a paid one', function (): void {
    [$bank, $plans] = ($this->collect)(BankIntegrationMode::Api, failSecond: true);
    $first = PrepareMerchantTransfers::run($bank, $this->october)->sole();
    expect($first->amount)->toBe(375_000);

    $this->travelTo(Collections::at('2026-10-28 06:10'));
    $this->artisan('deductions:run-days');

    expect(PrepareMerchantTransfers::run($bank, $this->october)->sole()->amount)->toBe(750_000)
        ->and(Collections::installment($plans[1], 1)->merchant_transfer_id)->toBe($first->id);
});
