<?php

declare(strict_types=1);

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\AutoRejectOverdueOrders;
use App\Actions\Orders\PartiallyAcceptOrder;
use App\Actions\Orders\RejectOrder;
use App\Actions\Orders\ResumeHeldOrder;
use App\Actions\Orders\TransferOrderToBranch;
use App\Data\Orders\ItemRejection;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderRejectionReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\BranchStock;
use App\Models\Order;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\AutoRejected;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\States\Orders\OrderStatus\Rejected;
use App\Support\Orders\OrderHolds;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->freezeSecond();
    $this->branch = Orders::branch();
    $this->dahra = Orders::branch($this->branch->merchant);
    $this->phone = Orders::phone($this->branch);
    $this->headphones = Orders::headphones($this->branch);
    BranchStock::factory()->for($this->phone, 'variant')->for($this->dahra)->create(['quantity' => 3]);
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->customer = Orders::customer();
    $this->order = Orders::place($this->customer, $this->branch, $this->phone, $this->headphones);
});

it('still takes every decision one second before the response deadline (M1)', function (): void {
    $this->travelTo($this->order->respond_by->subSecond());

    expect(AcceptOrder::run($this->owner, $this->order)->status)->toBeInstanceOf(Accepted::class)
        ->and(AutoRejectOverdueOrders::run())->toBe(0);
});

it('refuses accepting, partly accepting, rejecting and transferring at the deadline itself, and auto-rejects instead (M1)', function (): void {
    $this->travelTo($this->order->respond_by);
    $line = $this->order->items()->where('name', 'سماعات JBL')->sole();

    expect(fn () => AcceptOrder::run($this->owner, $this->order))->toThrow(OrderRefusal::class, 'deadline_passed')
        ->and(fn () => PartiallyAcceptOrder::run($this->owner, $this->order, [new ItemRejection($line, OrderRejectionReason::OutOfStock)]))->toThrow(OrderRefusal::class, 'deadline_passed')
        ->and(fn () => RejectOrder::run($this->owner, $this->order, OrderRejectionReason::OutOfStock))->toThrow(OrderRefusal::class, 'deadline_passed')
        ->and(fn () => TransferOrderToBranch::run($this->owner, $this->order, $this->dahra))->toThrow(OrderRefusal::class, 'deadline_passed')
        ->and($this->order->refresh()->status)->toBeInstanceOf(NewOrder::class)
        ->and(AutoRejectOverdueOrders::run())->toBe(1)
        ->and($this->order->refresh()->status)->toBeInstanceOf(AutoRejected::class);
});

it('partly accepts and rejects up to the last second (M1)', function (): void {
    $second = Orders::place(Orders::customer(), $this->branch, $this->phone);
    $line = $this->order->items()->where('name', 'سماعات JBL')->sole();
    $this->travelTo($second->respond_by->subSecond());

    expect(PartiallyAcceptOrder::run($this->owner, $this->order, [new ItemRejection($line, OrderRejectionReason::OutOfStock)])->status)->toBeInstanceOf(PartiallyRejected::class)
        ->and(RejectOrder::run($this->owner, $second, OrderRejectionReason::OutOfStock)->status)->toBeInstanceOf(Rejected::class);
});

it('refuses resuming an order held from new once its running deadline passed (M1)', function (): void {
    app(OrderHolds::class)->hold(OrderLifecycle::lock($this->order), OrderHoldReason::OutOfStock);
    $this->travelTo($this->order->respond_by);

    expect(fn () => ResumeHeldOrder::run($this->owner, $this->order))->toThrow(OrderRefusal::class, 'deadline_passed')
        ->and(fn () => RejectOrder::run($this->owner, $this->order, OrderRejectionReason::OutOfStock))->toThrow(OrderRefusal::class, 'deadline_passed');
});

it('resumes an order whose deadline was paused for the bank, even past the original deadline (M1)', function (): void {
    app(OrderHolds::class)->hold(OrderLifecycle::lock($this->order), OrderHoldReason::BankUnreachable);
    $this->travelTo($this->order->respond_by->addHour());

    $resumed = ResumeHeldOrder::run($this->owner, $this->order);

    expect($resumed->status)->toBeInstanceOf(NewOrder::class)
        ->and($resumed->respond_by->isFuture())->toBeTrue()
        ->and(AutoRejectOverdueOrders::run())->toBe(0);
});

it('keeps no deadline on an order held after acceptance (M1)', function (): void {
    $accepted = AcceptOrder::run($this->owner, $this->order);
    app(OrderHolds::class)->hold(OrderLifecycle::lock($accepted), OrderHoldReason::OutOfStock);
    Orders::stock($this->phone, $this->branch)->forceFill(['is_available' => true])->save();
    $this->travelTo($this->order->respond_by->addDay());

    expect(ResumeHeldOrder::run($this->owner, Order::query()->findOrFail($accepted->id))->status)->toBeInstanceOf(Accepted::class);
});
