<?php

declare(strict_types=1);

use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Organizations\MerchantStatus;
use App\Models\Branch;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->merchant = $this->branch->merchant;
});

it('greets the branch manager and loads the KPIs, tasks, today\'s orders and sales after the page', function (): void {
    $manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    Orders::place(Orders::customer(), $this->branch, Orders::phone($this->branch));

    $this->actingAs($manager)->get(route('merchant.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/dashboard')
            ->where('greeting.name', $manager->name)
            ->where('greeting.organization', $this->merchant->displayName())
            ->where('greeting.branch', $this->branch->name)
            ->where('store.status', 'active')
            ->where('is_first_day', false)
            ->where('branches', [])
            ->where('tour_seen', false)
            // The branch manager sees their branch's installments (MW-1.0 4103:40202 is drawn for هدى · مديرة فرع قرجي).
            ->where('can', ['financials' => true, 'installments' => true, 'sell' => true, 'orders' => true])
            ->missing('kpis')
            ->missing('sales')
            ->loadDeferredProps('home', fn (Assert $reload): Assert => $reload
                ->where('kpis.new', 1)
                ->where('kpis.installments', ['count' => 0, 'amount' => 0])
                ->where('tasks.0.key', 'awaiting_reply')
                ->where('tasks.0.count', 1)
                ->where('today_orders.total', 1)
                ->has('today_orders.rows.0', fn (Assert $row): Assert => $row
                    ->hasAll(['public_id', 'reference', 'product', 'customer', 'amount', 'status', 'respond_by'])
                    ->where('status', 'new')
                    ->missing('id')))
            ->loadDeferredProps('charts', fn (Assert $reload): Assert => $reload
                ->has('sales.months', 12)
                ->has('sales.daily_orders', 14)
                ->has('sales.top_products')));
});

it('shows the seller no money: no sales chart and no prices in today\'s orders', function (): void {
    $seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    Orders::place(Orders::customer(), $this->branch, Orders::phone($this->branch));

    $this->actingAs($seller)->get(route('merchant.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('can.financials', false)
            ->where('sales', null)
            ->loadDeferredProps('home', fn (Assert $reload): Assert => $reload
                ->where('today_orders.rows.0.amount', null)
                ->where('kpis.installments', null)));
});

it('lets the owner show one branch or all of them, and answers 404 for another store\'s branch', function (): void {
    $owner = staffMember(MerchantRole::Owner, $this->merchant);
    $other = Branch::factory()->for($this->merchant)->create(['name' => 'فرع الظهرة']);
    Orders::place(Orders::customer(), $this->branch, Orders::phone($this->branch));

    $this->actingAs($owner)->get(route('merchant.dashboard', ['branch' => $other->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('selected_branch', $other->public_id)
            ->where('greeting.branch', 'فرع الظهرة')
            ->has('branches', 2)
            ->where('can.installments', true)
            ->loadDeferredProps('home', fn (Assert $reload): Assert => $reload
                ->where('kpis.new', 0)
                ->where('today_orders.total', 0)
                ->has('kpis.installments')));

    $this->actingAs($owner)->get(route('merchant.dashboard', ['branch' => Branch::factory()->create()->public_id]))->assertNotFound();
});

it('marks the first day of an active store without orders, and the store states', function (): void {
    $owner = staffMember(MerchantRole::Owner, $this->merchant);

    $this->actingAs($owner)->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('is_first_day', true));

    $this->merchant->forceFill(['status' => MerchantStatus::Suspended, 'suspension_reason' => 'فواتير متأخرة'])->save();
    $owner->unsetRelation('organization');

    $this->actingAs($owner)->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('is_first_day', false)
            ->where('store', ['status' => 'suspended', 'suspension_reason' => 'فواتير متأخرة']));
});

it('is for merchant staff only', function (): void {
    $this->actingAs(staffMember(BankRole::Manager))->get(route('merchant.dashboard'))->assertForbidden();
});
