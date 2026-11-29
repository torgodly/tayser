<?php

declare(strict_types=1);

use App\Actions\Orders\PlaceCheckoutOrders;
use App\Contracts\Customers\CustomerCapacity;
use App\Enums\Customers\CapacityHoldStatus;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\CapacityHold;
use App\Models\Checkout;
use App\Models\Order;
use Tests\Support\Concurrency;
use Tests\Support\Orders;

beforeEach(function (): void {
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch, 10);
    $this->headphones = Orders::headphones($this->branch, 10);
    $this->customer = Orders::customer();
});

it('places parallel checkouts of one customer without a deadlock and never above the capacity (H1)', function (): void {
    $checkouts = collect(range(1, 4))->map(fn (): Checkout => Checkout::factory()->for($this->customer)->create([
        'cart' => Orders::cart([[$this->phone, $this->branch], [$this->headphones, $this->branch]])->toStored(),
    ]));

    $outcomes = Concurrency::race($checkouts->map(fn (Checkout $checkout): Closure => fn () => PlaceCheckoutOrders::run($checkout))->all());

    $placed = count(array_filter($outcomes, fn (string $outcome): bool => $outcome === Concurrency::OK));
    $refused = count(array_filter($outcomes, fn (string $outcome): bool => $outcome === OrderRefusal::class.': over_limit'));
    $held = (int) CapacityHold::query()->whereBelongsTo($this->customer)->where('status', CapacityHoldStatus::Held)->sum('monthly_amount');

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and($placed + $refused)->toBe(4, implode(' | ', $outcomes))
        ->and($placed)->toBe(1)
        ->and(Order::query()->count())->toBe($placed)
        ->and($held)->toBeLessThanOrEqual(792_000)
        ->and(app(CustomerCapacity::class)->available($this->customer->refresh())->dirham())->toBeGreaterThanOrEqual(0)
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe($placed);
});

it('places checkouts of different customers sharing products in opposite line order without a deadlock (M5)', function (): void {
    $other = Orders::customer();
    $first = Checkout::factory()->for($this->customer)->create(['cart' => Orders::cart([[$this->phone, $this->branch], [$this->headphones, $this->branch]])->toStored()]);
    $second = Checkout::factory()->for($other)->create(['cart' => Orders::cart([[$this->headphones, $this->branch], [$this->phone, $this->branch]])->toStored()]);

    $outcomes = Concurrency::race([fn () => PlaceCheckoutOrders::run($first), fn () => PlaceCheckoutOrders::run($second)]);

    expect($outcomes)->toBe([Concurrency::OK, Concurrency::OK])
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(2)
        ->and(Orders::stock($this->headphones, $this->branch)->reserved)->toBe(2);
});
