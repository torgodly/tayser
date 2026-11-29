<?php

declare(strict_types=1);

use App\Actions\Orders\PlaceCheckoutOrders;
use App\Models\Checkout;
use App\Models\Order;
use Tests\Support\Concurrency;
use Tests\Support\Orders;

beforeEach(function (): void {
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch, 10);
    $this->headphones = Orders::headphones($this->branch, 10);
    $this->bundle = Orders::bundle($this->branch, $this->phone, $this->headphones);
});

it('places a bundle checkout and a plain checkout sharing its items in the opposite order without a deadlock', function (): void {
    $bundle = Checkout::factory()->for(Orders::customer())->create([
        'cart' => Orders::bundleCart($this->bundle, [$this->phone, $this->headphones], $this->branch)->toStored(),
    ]);
    $plain = Checkout::factory()->for(Orders::customer())->create([
        'cart' => Orders::cart([[$this->headphones, $this->branch], [$this->phone, $this->branch]])->toStored(),
    ]);

    $outcomes = Concurrency::race([fn () => PlaceCheckoutOrders::run($bundle), fn () => PlaceCheckoutOrders::run($plain)]);

    expect($outcomes)->toBe([Concurrency::OK, Concurrency::OK])
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(2)
        ->and(Orders::stock($this->headphones, $this->branch)->reserved)->toBe(2);
});

it('sells the last bundle once when customers race for it, reserving every item or none', function (): void {
    Orders::stock($this->headphones, $this->branch)->forceFill(['quantity' => 1])->save();
    $checkouts = collect(range(1, 3))->map(fn (): Checkout => Checkout::factory()->for(Orders::customer())->create([
        'cart' => Orders::bundleCart($this->bundle, [$this->phone, $this->headphones], $this->branch)->toStored(),
    ]));

    $outcomes = Concurrency::race($checkouts->map(fn (Checkout $checkout): Closure => fn () => PlaceCheckoutOrders::run($checkout))->all());
    $placed = count(array_filter($outcomes, fn (string $outcome): bool => $outcome === Concurrency::OK));

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and($placed)->toBe(1, implode(' | ', $outcomes))
        ->and(Order::query()->count())->toBe(1)
        ->and(Orders::stock($this->headphones, $this->branch)->reserved)->toBe(1)
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(1);
});
