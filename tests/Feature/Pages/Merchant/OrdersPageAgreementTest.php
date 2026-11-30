<?php

declare(strict_types=1);

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\RejectOrder;
use App\Enums\Catalog\GrammaticalGender;
use App\Enums\Customers\Gender;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderRejectionReason;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\BranchStock;
use App\Models\Order;
use App\Support\Orders\OrderHolds;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Support\Header;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Orders;

/**
 * MW3 QA fixes on «الطلبات»: the customer's gender and the product's noun for Arabic agreement, the bank retry time,
 * this month's deliveries and this week's closed orders by default, and fresh sidebar counts after a decision.
 */
beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->customer = Orders::customer();
});

it('sends the customer\'s gender and the sold-out product\'s noun with its grammatical gender', function (): void {
    $this->customer->forceFill(['gender' => Gender::Female])->save();
    $this->phone->product->forceFill(['noun' => 'الجوال', 'grammatical_gender' => GrammaticalGender::Masculine])->save();
    $order = Orders::place($this->customer, $this->branch, $this->phone);
    BranchStock::query()->whereBelongsTo($this->branch)->update(['is_available' => false]);
    DB::transaction(fn () => app(OrderHolds::class)->hold(OrderLifecycle::lock($order), OrderHoldReason::OutOfStock));

    $this->actingAs($this->manager)->get(route('merchant.orders', ['status' => 'all', 'order' => $order->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('orders.data.0.customer_gender', 'female')
            ->where('order.customer_gender', 'female')
            ->where('order.items.0.noun', 'الجوال')
            ->where('order.items.0.grammatical_gender', 'masculine')
            ->where('order.hold.sold_out', ['noun' => 'الجوال', 'grammatical_gender' => 'masculine'])
            ->where('order.hold.next_retry_at', null));
});

it('says when the bank is asked again for an order it did not answer', function (): void {
    $this->travelTo(now()->setTime(10, 7));
    $order = Orders::place($this->customer, $this->branch, $this->phone);
    DB::transaction(fn () => app(OrderHolds::class)->hold(OrderLifecycle::lock($order), OrderHoldReason::BankUnreachable));

    $this->actingAs($this->manager)->get(route('merchant.orders', ['order' => $order->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('order.hold.next_retry_at', now()->setTime(10, 10)->toIso8601String()));
});

it('lists this month\'s deliveries and this week\'s closed orders unless a period is chosen', function (): void {
    $old = Orders::place($this->customer, $this->branch, $this->phone);
    $recent = Orders::place($this->customer, $this->branch, $this->phone);
    RejectOrder::run($this->manager, $old, OrderRejectionReason::OutOfStock);
    RejectOrder::run($this->manager, $recent, OrderRejectionReason::OutOfStock);
    Order::query()->whereKey($old->id)->update(['closed_at' => now()->subDays(10), 'created_at' => now()->subDays(10)]);

    $this->actingAs($this->manager)->get(route('merchant.orders', ['status' => 'closed']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.recent', 'week')->where('orders.meta.total', 1));

    $this->get(route('merchant.orders', ['status' => 'closed', 'from' => now()->subMonth()->toDateString()]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.recent', null)->where('orders.meta.total', 2));

    $this->get(route('merchant.orders', ['status' => 'delivered']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.recent', 'month')->where('orders.meta.total', 0));
});

it('gives fresh sidebar counts to a reload that asks for them, after a decision', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);
    $reload = fn (): array => $this->withHeaders([
        'X-Inertia' => 'true',
        Header::VERSION => (string) app(HandleInertiaRequests::class)->version(request()),
        Header::PARTIAL_COMPONENT => 'merchant/orders',
        Header::PARTIAL_ONLY => 'shell_counts',
        Header::EXCEPT_ONCE_PROPS => 'shell_counts.'.$this->manager->public_id,
    ])->get(route('merchant.orders'))->json('props.shell_counts');

    $this->actingAs($this->manager);
    expect($reload()['items']['orders'] ?? null)->toBe(1);

    AcceptOrder::run($this->manager, $order);
    expect($reload()['items']['orders'] ?? 0)->toBe(0);
});
