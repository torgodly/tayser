<?php

declare(strict_types=1);

use App\Enums\Identity\MerchantRole;
use App\Exports\Transfers\MerchantTransfersExport;
use App\Exports\Transfers\TransferStatementExport;
use App\Models\InstallmentPlan;
use App\Models\MerchantTransfer;
use App\States\Transfers\MerchantTransferStatus\Late;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\Collections;
use Tests\Support\Orders;

/** Two plans collected on 25 October and paid to the store's account on 1 November. */
beforeEach(function (): void {
    Notification::fake();
    $this->bank = Collections::bank();
    $this->branch = Orders::branch();
    $this->merchant = $this->branch->merchant;
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $headphones = Orders::headphones($this->branch);
    collect(range(1, 2))->each(fn (): InstallmentPlan => Collections::plan(Collections::customer($this->bank), $this->branch, $headphones));
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
    Collections::payableAccount($this->branch, $this->bank);
    $this->travelTo(Collections::at('2026-11-01 07:10'));
    $this->artisan('transfers:run-transfer-day');
    $this->transfer = $this->merchant->merchantTransfers()->sole();
    $this->travelTo(Collections::at('2026-11-05 10:00'));
});

it('shows the account by its last four digits, the KPIs and the transfers', function (): void {
    $this->actingAs($this->owner)->get(route('merchant.installments.transfers'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/bank-transfers')
            ->missing('page')
            ->where('transfer', null)
            ->loadDeferredProps(fn (Assert $reload): Assert => $reload
                ->where('page.account.last4', fn (string $last4): bool => strlen($last4) === 4)
                ->missing('page.account.iban')
                ->where('page.late', null)
                ->where('page.transfers.meta.total', 1)
                ->where('page.transfers.data.0.public_id', $this->transfer->public_id)
                ->where('page.summary.next_transfer.status', null)));
});

it('opens a transfer with its installments and reports a late one', function (): void {
    $this->actingAs($this->owner)->get(route('merchant.installments.transfers', ['transfer' => $this->transfer->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('transfer.public_id', $this->transfer->public_id)
            ->where('transfer.second_attempt_count', 0)
            ->where('transfer.installments_total', 2)
            ->has('transfer.installments', 2));

    MerchantTransfer::query()->whereKey($this->transfer->id)->update(['status' => Late::$name, 'received_at' => null]);
    $this->travelTo(Collections::at('2026-11-03 10:00'));
    $this->get(route('merchant.installments.transfers'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->loadDeferredProps(fn (Assert $reload): Assert => $reload
                ->where('page.late', ['scheduled_on' => '2026-11-01', 'days' => 2, 'bank' => $this->bank->name])));
});

it('keeps other stores\' transfers out and the page from staff without finance', function (): void {
    $otherOwner = staffMember(MerchantRole::Owner, Orders::branch()->merchant);
    $this->actingAs($otherOwner)->get(route('merchant.installments.transfers', ['transfer' => $this->transfer->public_id]))->assertNotFound();
    $this->get(route('merchant.installments.transfers.statement', $this->transfer))->assertNotFound();

    $this->actingAs(staffMember(MerchantRole::BranchManager, branch: $this->branch))
        ->get(route('merchant.installments.transfers'))->assertForbidden();
});

it('downloads the transfers and one transfer\'s statement', function (): void {
    Excel::fake();
    $this->actingAs($this->owner);

    $this->get(route('merchant.installments.transfers.export'))->assertOk();
    $this->get(route('merchant.installments.transfers.statement', $this->transfer))->assertOk();

    Excel::assertDownloaded('tayser-transfers-2026-11-05.xlsx', fn (MerchantTransfersExport $export): bool => true);
    Excel::assertDownloaded('tayser-transfer-'.$this->transfer->reference().'.xlsx', fn (TransferStatementExport $export): bool => iterator_count($export->generator()) === 2);
});
