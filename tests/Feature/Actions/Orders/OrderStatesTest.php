<?php

declare(strict_types=1);

use App\Data\Orders\OrderListFilter;
use App\Enums\Orders\OrderEventType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\SaleSession;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\AutoRejected;
use App\States\Orders\OrderStatus\Delivered;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use App\States\Orders\OrderStatus\OrderStatus;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\Rejected;
use App\States\Sales\SaleSessionStatus\Cart;
use App\States\Sales\SaleSessionStatus\Confirmed;
use App\States\Sales\SaleSessionStatus\Expired;

it('allows only the documented order transitions', function (string $from, string $to, bool $allowed): void {
    $order = Order::factory()->make(['status' => $from]);

    expect($order->status->canTransitionTo($to))->toBe($allowed);
})->with([
    'new → accepted' => [NewOrder::class, Accepted::class, true],
    'new → ready' => [NewOrder::class, Ready::class, false],
    'new → delivered' => [NewOrder::class, Delivered::class, false],
    'accepted → rejected' => [Accepted::class, Rejected::class, false],
    'rejected → accepted' => [Rejected::class, Accepted::class, false],
    'auto-rejected → new' => [AutoRejected::class, NewOrder::class, false],
    'on hold → accepted' => [OnHold::class, Accepted::class, true],
    'ready → delivered' => [Ready::class, Delivered::class, true],
]);

it('closes rejected and cancelled orders for good', function (): void {
    expect(Order::factory()->rejected()->make()->status->isClosed())->toBeTrue()
        ->and(Order::factory()->make()->status->isClosed())->toBeFalse()
        ->and(OrderStatus::named('on_hold'))->toBe(OnHold::class)
        ->and(OrderStatus::named('nope'))->toBeNull();
});

it('keeps the list tabs in step with the order states', function (): void {
    $tabbed = collect(OrderListFilter::TABS)->flatten()->unique()->sort()->values()->all();

    expect(array_diff($tabbed, OrderListFilter::allStatuses()))->toBe([]);
});

it('lets a sale session go only forward', function (): void {
    expect(SaleSession::factory()->make()->status)->toBeInstanceOf(Cart::class)
        ->and(SaleSession::factory()->make()->status->canTransitionTo(Confirmed::class))->toBeFalse()
        ->and(SaleSession::factory()->expired()->make()->status->canTransitionTo(Cart::class))->toBeFalse()
        ->and(SaleSession::factory()->expired()->make()->status)->toBeInstanceOf(Expired::class);
});

it('keeps the timeline append-only', function (): void {
    $event = OrderEvent::factory()->create(['type' => OrderEventType::Placed]);

    expect(fn () => $event->update(['payload' => ['x' => 1]]))->toThrow(LogicException::class)
        ->and(fn () => $event->delete())->toThrow(LogicException::class);
});

it('abbreviates the customer name for merchants and the public', function (string $name, string $shown): void {
    expect((new Customer(['name' => $name]))->shopperDisplayName())->toBe($shown);
})->with([
    ['سالم الورفلي', 'سالم و.'],
    ['نوال رمضان', 'نوال ر.'],
    ['أحمد محمد المصراتي', 'أحمد م.'],
    ['هالة', 'هالة'],
]);
