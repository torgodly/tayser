<?php

declare(strict_types=1);

use App\Actions\Transfers\ExecuteMerchantTransfer;
use App\Actions\Transfers\PrepareMerchantTransfers;
use App\Enums\Ledger\LedgerEventType;
use App\Models\JournalEntry;
use App\States\Plans\InstallmentStatus\Deducted;
use App\States\Transfers\MerchantTransferStatus\Received;
use App\States\Transfers\MerchantTransferStatus\Scheduled;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Collections;
use Tests\Support\Orders;

/**
 * M2 (wave 3 review): a transfer is claimed, paid outside any transaction under its reference as
 * the idempotency key, then recorded. A crash between the bank paying and Tayser recording it is
 * retried safely: the replayed key answers the first payment and nothing is paid twice.
 */
beforeEach(function (): void {
    Notification::fake();
    $this->bank = Collections::bank();
    $branch = Orders::branch();
    Collections::payableAccount($branch, $this->bank);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $plan = Collections::plan(Collections::customer($this->bank), $branch, Orders::headphones($branch));
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
    expect(Collections::installment($plan, 1)->status)->toBeInstanceOf(Deducted::class);
    $this->travelTo(Collections::at('2026-11-01 07:00'));
    $this->transfer = PrepareMerchantTransfers::run($this->bank, CarbonImmutable::create(2026, 10, 1))->sole();
});

it('replays the idempotency key after a crash between payment and recording, paying once', function (): void {
    Collections::api()->crashAfterNextPayment();

    expect(fn () => ExecuteMerchantTransfer::run(null, $this->transfer))->toThrow(RuntimeException::class);

    $claimed = $this->transfer->refresh();
    expect($claimed->status)->toBeInstanceOf(Scheduled::class)
        ->and($claimed->payment_attempted_at)->not->toBeNull()
        ->and($claimed->transfer_account_id)->not->toBeNull()
        ->and(Collections::api()->timesPaid($claimed->reference()))->toBe(1)
        ->and(JournalEntry::query()->where('event_type', LedgerEventType::TransferToMerchant)->count())->toBe(0);

    $this->artisan('transfers:run-transfer-day');

    expect($this->transfer->refresh()->status)->toBeInstanceOf(Received::class)
        ->and($this->transfer->bank_reference)->toBe('API-'.$this->transfer->reference())
        ->and(Collections::api()->timesPaid($this->transfer->reference()))->toBe(1)
        ->and(JournalEntry::query()->where('event_type', LedgerEventType::TransferToMerchant)->count())->toBe(2); // one per book
});

it('calls the bank outside any transaction of its own, with the transfer reference as the key', function (): void {
    $testLevel = DB::transactionLevel(); // the test's own refresh transaction

    $paid = ExecuteMerchantTransfer::run(null, $this->transfer);

    expect(Collections::api()->payCalls())->toBe([['key' => $this->transfer->reference(), 'transaction_level' => $testLevel]])
        ->and($paid->status)->toBeInstanceOf(Received::class);
});
