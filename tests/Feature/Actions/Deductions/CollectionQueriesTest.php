<?php

declare(strict_types=1);

use App\Actions\Deductions\ListFailedDeductions;
use App\Actions\Deductions\ShowDeductionBatch;
use App\Actions\Deductions\ShowDeductionDashboard;
use App\Actions\Plans\BuildArrearsAging;
use App\Actions\Plans\ListMerchantInstallments;
use App\Actions\Plans\ShowInstallmentPlan;
use App\Actions\Transfers\ListBankTransfers;
use App\Actions\Transfers\ListMerchantTransfers;
use App\Actions\Transfers\ShowMerchantTransfer;
use App\Data\Plans\InstallmentListFilter;
use App\Enums\Identity\MerchantRole;
use App\Models\Customer;
use App\Models\InstallmentPlan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Collections;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->bank = Collections::bank();
    $this->branch = Orders::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->officer = Collections::collector($this->bank);
    $this->october = CarbonImmutable::create(2026, 10, 1);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $headphones = Orders::headphones($this->branch);
    $this->plans = collect(range(1, 3))->map(fn (): InstallmentPlan => Collections::plan(Collections::customer($this->bank), $this->branch, $headphones));
    Collections::api()->failNext(Collections::installment($this->plans[2], 1)->reference);
    Collections::api()->failNext(Collections::installment($this->plans[2], 1)->reference);
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
    Collections::api()->failNext(Collections::installment($this->plans[2], 1)->reference);
    $this->travelTo(Collections::at('2026-10-28 06:10'));
    $this->artisan('deductions:run-days');
    Collections::payableAccount($this->branch, $this->bank);
    $this->travelTo(Collections::at('2026-11-01 07:10'));
    $this->artisan('transfers:run-transfer-day');
    $this->travelTo(Collections::at('2026-11-05 10:00'));
});

it('shows the bank its month: KPIs, batches and installments (B-5.0)', function (): void {
    $page = ShowDeductionDashboard::run($this->officer, $this->bank, $this->october);

    expect($page->summary['required'])->toBe(['count' => 3, 'amount' => 96_000])
        ->and($page->summary['succeeded'])->toBe(['count' => 2, 'amount' => 64_000])
        ->and($page->summary['failed'])->toBe(['count' => 1, 'amount' => 32_000])
        ->and($page->summary['retry_date'])->toBe('2026-10-28')
        ->and($page->summary['batches'])->toHaveCount(2)
        ->and($page->items->total())->toBe(3)
        ->and($page->items->items()[0])->toHaveKeys(['reference', 'customer', 'account', 'merchant', 'status', 'method'])
        ->and($page->items->items()[0])->not->toHaveKeys(['id', 'salary']);
});

it('lists the failed deductions with their attempts, and a batch result (B-5.2, B-5.3)', function (): void {
    $failed = ListFailedDeductions::run($this->officer, $this->bank, $this->october);
    $result = ShowDeductionBatch::run($this->officer, Collections::batch($this->bank));

    expect($failed->summary['failed'])->toBe(['count' => 1, 'amount' => 32_000])
        ->and($failed->summary['moved_to_end']['count'])->toBe(1)
        ->and($failed->items->items()[0]['attempts'])->toHaveCount(2)
        ->and($result->summary['succeeded'])->toBe(['count' => 2, 'amount' => 64_000])
        ->and($result->summary['failed'])->toBe(['count' => 1, 'amount' => 32_000]);
});

it('shows the store its installments without salary or limit, a customer plan and its transfers (MW-6.0, MW-6.2, MW-6.3)', function (): void {
    $installments = ListMerchantInstallments::run($this->owner, $this->branch->merchant, new InstallmentListFilter($this->october));
    $plan = ShowInstallmentPlan::run($this->owner, $this->plans[2]);
    $transfers = ListMerchantTransfers::run($this->owner, $this->branch->merchant);
    $transfer = ShowMerchantTransfer::run($this->owner, $this->bank->merchantTransfers()->sole());
    $row = $installments->items->items()[0];

    expect($installments->summary['expected'])->toBe(['count' => 3, 'amount' => 96_000])
        ->and($installments->summary['collected']['count'])->toBe(2)
        ->and($installments->summary['moved_to_end']['count'])->toBe(1)
        ->and($row['status'])->toBe('moved_to_end')
        ->and($row['customer'])->toBe('سالم و.')
        ->and($row['account'])->toBeNull()
        ->and(json_encode([$installments->items->items(), $plan, $transfer->items->items()]))->not->toContain('salary_amount')->not->toContain('available_amount')->not->toContain('national_id')
        ->and($plan['moved_count'])->toBe(1)
        ->and($plan['months_now'])->toBe(12)
        ->and($plan['installments'])->toHaveCount(13)
        ->and($transfers->summary['last_transfer']['amount'])->toBe(64_000)
        ->and($transfers->summary['this_year'])->toBe(64_000)
        ->and($transfer->items->total())->toBe(2)
        ->and(ListMerchantInstallments::run($this->owner, $this->branch->merchant, new InstallmentListFilter($this->october, search: 'لا أحد'))->items->total())->toBe(0);
});

it('shows the bank its transfers and both sides the arrears aging (B-6.1, R8.3)', function (): void {
    $transfers = ListBankTransfers::run($this->officer, $this->bank, $this->october);
    $aging = BuildArrearsAging::run($this->officer, $this->bank);

    expect($transfers->summary['executed'])->toBe(['count' => 1, 'amount' => 64_000])
        ->and($transfers->items->items()[0]['merchant'])->toBe('الريادة للإلكترونيات')
        ->and($aging['total'])->toBe(['count' => 1, 'amount' => 32_000])
        ->and($aging['buckets']['1_30'])->toBe(['count' => 1, 'amount' => 32_000])
        ->and($aging['customers'])->toBe(1)
        ->and(BuildArrearsAging::run($this->owner, $this->branch->merchant, CarbonImmutable::parse('2027-01-10'))['buckets']['61_90']['count'])->toBe(1);
});

it('shows empty months and keeps the queries per page fixed', function (): void {
    expect(ShowDeductionDashboard::run($this->officer, $this->bank, CarbonImmutable::create(2028, 5, 1))->items->total())->toBe(0);

    ListMerchantInstallments::run($this->owner, $this->branch->merchant, new InstallmentListFilter($this->october)); // warms the permission cache
    DB::enableQueryLog();
    ShowDeductionDashboard::run($this->officer, $this->bank, $this->october);
    ListMerchantInstallments::run($this->owner, $this->branch->merchant, new InstallmentListFilter($this->october));
    $baseline = count(DB::getQueryLog());

    $headphones = $this->branch->merchant->products()->firstOrFail()->variants()->firstOrFail();
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    Collections::plan(Customer::factory()->active($this->bank)->create(), $this->branch, $headphones);
    Collections::plan(Customer::factory()->active($this->bank)->create(), $this->branch, $headphones);

    DB::flushQueryLog();
    ShowDeductionDashboard::run($this->officer, $this->bank, $this->october);
    ListMerchantInstallments::run($this->owner, $this->branch->merchant, new InstallmentListFilter($this->october));

    expect(count(DB::getQueryLog()))->toBe($baseline);
});
