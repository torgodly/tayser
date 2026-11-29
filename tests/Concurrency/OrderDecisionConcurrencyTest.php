<?php

declare(strict_types=1);

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\AutoRejectOverdueOrders;
use App\Actions\Orders\RejectOrder;
use App\Actions\Orders\TransferOrderToBranch;
use App\Enums\Customers\CapacityHoldStatus;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderRejectionReason;
use App\Models\BranchStock;
use App\Models\CapacityHold;
use App\Models\Order;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\AutoRejected;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\Rejected;
use Tests\Support\Concurrency;
use Tests\Support\Orders;

beforeEach(function (): void {
    $this->branch = Orders::branch();
    $this->dahra = Orders::branch($this->branch->merchant);
    $this->phone = Orders::phone($this->branch, 10);
    $this->headphones = Orders::headphones($this->branch, 10);
    foreach ([$this->phone, $this->headphones] as $variant) {
        BranchStock::factory()->for($variant, 'variant')->for($this->dahra)->create(['quantity' => 10]);
    }
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
});

it('transfers two orders to each other\'s branch at once without a deadlock (M3)', function (): void {
    $first = Orders::place(Orders::customer(), $this->branch, $this->phone, $this->headphones);
    $second = Orders::place(Orders::customer(), $this->dahra, $this->phone, $this->headphones);

    $outcomes = Concurrency::race([
        fn () => TransferOrderToBranch::run($this->owner, $first, $this->dahra),
        fn () => TransferOrderToBranch::run($this->owner, $second, $this->branch),
    ]);

    expect($outcomes)->toBe([Concurrency::OK, Concurrency::OK])
        ->and($first->refresh()->branch_id)->toBe($this->dahra->id)
        ->and($second->refresh()->branch_id)->toBe($this->branch->id)
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(1)
        ->and(Orders::stock($this->phone, $this->dahra)->reserved)->toBe(1)
        ->and(Orders::stock($this->headphones, $this->branch)->reserved)->toBe(1)
        ->and(Orders::stock($this->headphones, $this->dahra)->reserved)->toBe(1);
});

it('accepts, rejects and auto-rejects orders of one customer at once without a deadlock (M5)', function (): void {
    $customer = Orders::customer(salaryAmount: 6_000_000);
    $overdue = Orders::place($customer, $this->branch, $this->phone, $this->headphones);
    $this->travel(1)->minutes();
    $onTime = Orders::place($customer, $this->branch, $this->headphones, $this->phone);
    $this->travel(1)->minutes();
    $rejected = Orders::place($customer, $this->branch, $this->phone);
    $this->travelBack();
    Order::query()->whereKey($overdue->id)->update(['respond_by' => now()->subMinute()]);

    $outcomes = Concurrency::race([
        fn () => AutoRejectOverdueOrders::run(),
        fn () => AcceptOrder::run($this->owner, $overdue),
        fn () => AcceptOrder::run($this->owner, $onTime),
        fn () => RejectOrder::run($this->owner, $rejected, OrderRejectionReason::OutOfStock),
    ]);

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and($outcomes[0])->toBe(Concurrency::OK)
        ->and($outcomes[1])->toMatch('/deadline_passed|transition_not_allowed/')
        ->and(array_slice($outcomes, 2))->toBe([Concurrency::OK, Concurrency::OK])
        ->and($overdue->refresh()->status)->toBeInstanceOf(AutoRejected::class)
        ->and($onTime->refresh()->status)->toBeInstanceOf(Accepted::class)
        ->and($rejected->refresh()->status)->toBeInstanceOf(Rejected::class)
        ->and(CapacityHold::query()->where('status', CapacityHoldStatus::Held)->count())->toBe(2)
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(1)
        ->and(Orders::stock($this->headphones, $this->branch)->reserved)->toBe(1);
});

it('lets exactly one of an acceptance and the auto-rejection at the deadline win (M5)', function (): void {
    $order = Orders::place(Orders::customer(), $this->branch, $this->phone);
    Order::query()->whereKey($order->id)->update(['respond_by' => now()->addSecond()]);

    $outcomes = Concurrency::race([
        function (): void {
            usleep(600_000);
            AutoRejectOverdueOrders::run();
        },
        fn () => AcceptOrder::run($this->owner, $order),
    ]);

    $status = $order->refresh()->status;

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and($status instanceof Accepted || $status instanceof AutoRejected)->toBeTrue()
        ->and($status)->not->toBeInstanceOf(NewOrder::class)
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe($status instanceof Accepted ? 1 : 0);
});
