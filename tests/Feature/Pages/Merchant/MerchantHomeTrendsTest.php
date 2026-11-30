<?php

declare(strict_types=1);

use App\Enums\Identity\MerchantRole;
use App\Enums\Organizations\MerchantStatus;
use App\Models\Order;
use App\Support\Dashboard\HomeTrends;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->merchant = $this->branch->merchant;
});

it('gives every KPI card a 30-day series and compares waiting orders with this time yesterday (M02, QA 16)', function (): void {
    $manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $phone = Orders::phone($this->branch, 10);
    $yesterday = Orders::place(Orders::customer(), $this->branch, $phone);
    Order::query()->whereKey($yesterday->id)->update(['created_at' => now()->subDays(2)]);
    Orders::place(Orders::customer(), $this->branch, $phone);
    Orders::place(Orders::customer(), $this->branch, $phone);

    $this->actingAs($manager)->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->loadDeferredProps('home', fn (Assert $reload): Assert => $reload
                ->where('kpis.new', 3)
                ->where('kpis.new_yesterday', 1)
                ->has('kpis.trend.new', HomeTrends::DAYS)
                ->where('kpis.trend.new.29', 2)
                ->where('kpis.trend.new.27', 1)
                ->has('kpis.trend.ready', HomeTrends::DAYS)
                ->has('kpis.trend.sales', HomeTrends::DAYS)
                ->has('kpis.trend.installments', HomeTrends::MONTHS)));
});

it('hides the money series from the seller and gives the owner the monthly installments', function (): void {
    $this->actingAs(staffMember(MerchantRole::Seller, branch: $this->branch))->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->loadDeferredProps('home', fn (Assert $reload): Assert => $reload
                ->where('kpis.trend.sales', null)
                ->has('kpis.trend.new', HomeTrends::DAYS)));

    $this->actingAs(staffMember(MerchantRole::Owner, $this->merchant))->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->loadDeferredProps('home', fn (Assert $reload): Assert => $reload
                ->has('kpis.trend.installments', HomeTrends::MONTHS)));
});

it('lists the activation steps while the store is pending activation (M11)', function (): void {
    $this->merchant->forceFill(['status' => MerchantStatus::PendingActivation, 'agreement_accepted_at' => null])->save();

    $owner = staffMember(MerchantRole::Owner, $this->merchant);

    $this->actingAs($owner)->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('activation', 4)
            ->where('activation.0.key', 'commercial_register')
            ->where('activation.3', ['key' => 'agreement', 'done' => false, 'by' => 'you', 'details' => []]));

    $this->merchant->forceFill(['status' => MerchantStatus::Active])->save();
    $this->actingAs($owner->fresh() ?? $owner)->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('activation', null));
});
