<?php

declare(strict_types=1);

use App\Actions\Catalog\ChangeProductsVisibility;
use App\Actions\Catalog\StopBundle;
use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\MarkOrderDelivered;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\Orders\RejectOrder;
use App\Actions\Orders\ShowOrder;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderRejectionReason;
use App\Enums\Orders\OrderSource;
use App\Enums\Plans\PlanDuration;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Bundle;
use App\Models\CapacityHold;
use App\Support\Catalog\OpenOrders;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch, 5);
    $this->headphones = Orders::headphones($this->branch, 5);
    $this->bundle = Orders::bundle($this->branch, $this->phone, $this->headphones);
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->customer = Orders::customer();
});

it('sells a bundle as one order line: the bundle price and items snapshot, stock reserved per item and a capacity hold (ADR 0006 Orders §15)', function (): void {
    $checkout = Orders::checkout($this->customer, Orders::bundleCart($this->bundle, [$this->phone, $this->headphones], $this->branch));
    $order = $checkout->orders()->sole();
    $item = $order->items()->with('components')->sole();

    expect($order->source)->toBe(OrderSource::Bundle)
        ->and($order->total_amount)->toBe(4_800_000)
        ->and($order->schedule)->toBe(array_fill(0, 12, 400_000))
        ->and($item->isBundle())->toBeTrue()
        ->and($item->bundle_id)->toBe($this->bundle->id)
        ->and($item->product_variant_id)->toBeNull()
        ->and([$item->name, $item->merchant_installment_unit_amount, $item->customer_installment_unit_amount])->toBe(['باقة الهاتف والسماعة', 4_000_000, 4_800_000])
        ->and($item->components->pluck('name')->all())->toBe(['سامسونج Galaxy A55', 'سماعات JBL'])
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(1)
        ->and(Orders::stock($this->headphones, $this->branch)->reserved)->toBe(1)
        ->and(CapacityHold::query()->whereMorphedTo('holder', $item)->value('monthly_amount'))->toBe(400_000)
        ->and(OpenOrders::countOnBundles(Bundle::query()->get())->sole()->open_orders_count)->toBe(1)
        ->and(OpenOrders::ofProduct($this->phone->product))->toBe(1);

    $details = ShowOrder::run($this->owner, $order);
    expect($details['items'][0]['is_bundle'])->toBeTrue()
        ->and(array_column($details['items'][0]['components'], 'name'))->toBe(['سامسونج Galaxy A55', 'سماعات JBL']);
});

it('keeps the snapshot after the bundle\'s price changes and the bundle stops; the open order completes and commits every item', function (): void {
    $order = Orders::checkout(Orders::customer(salaryAmount: 4_800_000), Orders::bundleCart($this->bundle, [$this->phone, $this->headphones], $this->branch, 2))->orders()->sole();
    $this->bundle->forceFill(['merchant_installment_amount' => 5_000_000])->save();
    StopBundle::run($this->owner, $this->bundle);

    AcceptOrder::run($this->owner, $order);
    MarkOrderDelivered::run(MarkOrderReady::run($this->owner, $order->refresh()));

    expect($order->items()->sole()->merchant_installment_unit_amount)->toBe(4_000_000)
        ->and([Orders::stock($this->phone, $this->branch)->quantity, Orders::stock($this->phone, $this->branch)->reserved])->toBe([3, 0])
        ->and([Orders::stock($this->headphones, $this->branch)->quantity, Orders::stock($this->headphones, $this->branch)->reserved])->toBe([3, 0]);
});

it('releases every item\'s stock when the bundle order is rejected', function (): void {
    $order = Orders::checkout($this->customer, Orders::bundleCart($this->bundle, [$this->phone, $this->headphones], $this->branch))->orders()->sole();

    RejectOrder::run($this->owner, $order, OrderRejectionReason::OutOfStock);

    expect(Orders::stock($this->phone, $this->branch)->reserved)->toBe(0)
        ->and(Orders::stock($this->headphones, $this->branch)->reserved)->toBe(0);
});

it('offers only the bundle\'s own plan lengths', function (): void {
    expect(fn () => Orders::checkout($this->customer, Orders::bundleCart($this->bundle, [$this->phone, $this->headphones], $this->branch, months: PlanDuration::ThreeMonths)))
        ->toThrow(OrderRefusal::class, 'plan_not_offered');
});

it('refuses a stopped bundle, a bundle without one variant per product, and a sold-out item', function (): void {
    expect(fn () => Orders::checkout($this->customer, Orders::bundleCart($this->bundle, [$this->phone], $this->branch)))
        ->toThrow(OrderRefusal::class, 'bundle_options_invalid')
        ->and(fn () => Orders::checkout($this->customer, Orders::bundleCart($this->bundle, [$this->phone, $this->headphones], $this->branch, 6)))
        ->toThrow(OrderRefusal::class, 'cart_changed');

    StopBundle::run($this->owner, $this->bundle);

    expect(fn () => Orders::checkout($this->customer, Orders::bundleCart($this->bundle->refresh()->load(['merchant', 'products.category']), [$this->phone, $this->headphones], $this->branch)))
        ->toThrow(OrderRefusal::class, 'product_unavailable');
});

it('holds a bundle order at acceptance when one of its items was hidden by the store (MW-3.4)', function (): void {
    $order = Orders::checkout($this->customer, Orders::bundleCart($this->bundle, [$this->phone, $this->headphones], $this->branch))->orders()->sole();
    ChangeProductsVisibility::run($this->owner, $this->branch->merchant, [$this->headphones->product->public_id], true);

    expect(fn () => AcceptOrder::run($this->owner, $order))->toThrow(OrderRefusal::class, 'order_on_hold')
        ->and($order->refresh()->hold_reason)->toBe(OrderHoldReason::NotOnSale);
});
