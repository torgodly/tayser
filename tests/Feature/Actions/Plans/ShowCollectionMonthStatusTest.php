<?php

declare(strict_types=1);

use App\Actions\Plans\ShowCollectionMonthStatus;
use App\Enums\Identity\MerchantRole;
use App\Models\InstallmentPlan;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Collections;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->bank = Collections::bank();
    $this->branch = Orders::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->october = CarbonImmutable::create(2026, 10, 1);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $headphones = Orders::headphones($this->branch);
    $this->plans = collect(range(1, 2))->map(fn (): InstallmentPlan => Collections::plan(Collections::customer($this->bank), $this->branch, $headphones));
});

it('reports nothing while the bank answers and has recorded every result', function (): void {
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');

    expect(ShowCollectionMonthStatus::run($this->owner, $this->branch->merchant, $this->october))
        ->toBe(['stale' => null, 'awaiting' => []]);
});

it('reports stale bank data and the installments waiting for results, due three working days after the file', function (): void {
    Collections::api()->goDown();
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
    $this->travelTo(Collections::at('2026-10-26 09:00'));

    $status = ShowCollectionMonthStatus::run($this->owner, $this->branch->merchant, $this->october);

    // Sunday 25 October: Monday 26, Tuesday 27 and Wednesday 28 are the three working days.
    expect($status['stale'])->toBe(['last_updated_at' => null])
        ->and($status['awaiting'])->toBe([[
            'bank' => $this->bank->name,
            'count' => 2,
            'amount' => (int) $this->plans->sum(fn (InstallmentPlan $plan): int => Collections::installment($plan, 1)->amount),
            'expected_by' => '2026-10-28',
        ]]);
});

it('keeps the month from staff without the installments permission', function (): void {
    ShowCollectionMonthStatus::run(staffMember(MerchantRole::Seller, branch: $this->branch), $this->branch->merchant, $this->october);
})->throws(AuthorizationException::class);
