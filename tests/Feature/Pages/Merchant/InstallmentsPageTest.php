<?php

declare(strict_types=1);

use App\Enums\Identity\MerchantRole;
use App\Exports\Plans\MerchantInstallmentsExport;
use App\Models\InstallmentPlan;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\Collections;
use Tests\Support\Orders;

/**
 * October 2026 at an API bank: three plans; the third customer's first installment fails twice and moves to the end of
 * the plan; the other two are collected on the 25th and transferred on 1 November.
 */
beforeEach(function (): void {
    Notification::fake();
    $this->bank = Collections::bank();
    $this->branch = Orders::branch();
    $this->merchant = $this->branch->merchant;
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $headphones = Orders::headphones($this->branch);
    $this->plans = collect(range(1, 3))->map(fn (): InstallmentPlan => Collections::plan(Collections::customer($this->bank), $this->branch, $headphones));
    $failing = Collections::installment($this->plans[2], 1)->reference;
    Collections::api()->failNext($failing);
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
    Collections::api()->failNext($failing);
    $this->travelTo(Collections::at('2026-10-28 06:10'));
    $this->artisan('deductions:run-days');
    $this->travelTo(Collections::at('2026-11-05 10:00'));
});

it('shows the collection month: transfer day, KPIs and rows, never a salary or national ID', function (): void {
    $this->actingAs($this->owner)->get(route('merchant.installments'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/installments')
            ->where('month.value', '2026-10')
            ->where('month.transfer_on', '2026-11-01')
            ->where('can.transfers', true)
            ->missing('installments')
            ->where('plan', null)
            ->loadDeferredProps(fn (Assert $reload): Assert => $reload
                ->where('installments.summary.expected.count', 3)
                ->where('installments.summary.collected.count', 2)
                ->where('installments.summary.moved_to_end.count', 1)
                ->where('installments.meta.total', 3)
                ->where('installments.status', ['stale' => null, 'awaiting' => []])
                ->has('installments.data.0', fn (Assert $row): Assert => $row
                    ->where('status', 'moved_to_end')
                    ->where('moved_to.sequence', 13)
                    ->where('retry_on', '2026-10-28')
                    ->where('phone', fn (string $phone): bool => str_contains($phone, '•••'))
                    ->where('account', null)
                    ->missing('salary')->missing('national_id')->missing('id')
                    ->etc())));
});

it('narrows by tab and search, and opens a plan with its schedule', function (): void {
    $this->actingAs($this->owner);
    $moved = Collections::installment($this->plans[2], 1);

    $this->get(route('merchant.installments', ['month' => '2026-10', 'tab' => 'collected']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('filters.tab', 'collected')
            ->loadDeferredProps(fn (Assert $reload): Assert => $reload->where('installments.meta.total', 2)));
    $this->get(route('merchant.installments', ['month' => '2026-10', 'search' => $moved->plan->order->reference]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->loadDeferredProps(fn (Assert $reload): Assert => $reload->where('installments.meta.total', 1)));

    $this->get(route('merchant.installments', ['month' => '2026-10', 'installment' => $moved->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('plan.focus', $moved->public_id)
            ->where('plan.moved_count', 1)
            ->has('plan.installments', 13)
            ->where('plan.installments.0.status', 'moved_to_end')
            ->where('plan.installments.12.moved_from', true));
});

it('keeps another store\'s installment out and the page from staff without the permission', function (): void {
    $otherBranch = Orders::branch();
    $elsewhere = Collections::plan(Collections::customer($this->bank), $otherBranch, Orders::headphones($otherBranch));
    $this->actingAs($this->owner)
        ->get(route('merchant.installments', ['installment' => Collections::installment($elsewhere, 1)->public_id]))
        ->assertNotFound();

    $this->actingAs(staffMember(MerchantRole::Seller, branch: $this->branch))->get(route('merchant.installments'))->assertForbidden();
    $this->actingAs(staffMember(MerchantRole::BranchManager, branch: $this->branch))->get(route('merchant.installments'))->assertForbidden();
});

it('exports the month as filtered', function (): void {
    Excel::fake();

    $this->actingAs($this->owner)->get(route('merchant.installments.export', ['month' => '2026-10', 'tab' => 'collected']))->assertOk();

    Excel::assertDownloaded('tayser-installments-2026-10.xlsx', fn (MerchantInstallmentsExport $export): bool => iterator_count($export->generator()) === 2);
});
