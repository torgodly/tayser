<?php

declare(strict_types=1);

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\AutoRejectOverdueOrders;
use App\Actions\Orders\MarkOrderDelivered;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\Orders\RemindOrderDeadlines;
use App\Actions\Orders\StartPreparingOrder;
use App\Contracts\Customers\CustomerCapacity;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderNotice;
use App\Enums\Orders\OrderRejectionReason;
use App\Events\Orders\OrderDelivered;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\JournalEntry;
use App\Notifications\Orders\OrderNotification;
use App\States\Orders\OrderStatus\AutoRejected;
use App\States\Orders\OrderStatus\Delivered;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\Preparing;
use App\States\Orders\OrderStatus\Ready;
use App\Support\Orders\OrderHolds;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->customer = Orders::customer();
});

it('auto-rejects an unanswered order after 24 hours, releases everything and tells both sides (GS5-05)', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);

    $this->travel(23)->hours();
    expect(AutoRejectOverdueOrders::run())->toBe(0);

    $this->travel(2)->hours();
    expect(AutoRejectOverdueOrders::run())->toBe(1)
        ->and(AutoRejectOverdueOrders::run())->toBe(0);

    $order->refresh();
    expect($order->status)->toBeInstanceOf(AutoRejected::class)
        ->and($order->rejection_reason)->toBe(OrderRejectionReason::NoReply)
        ->and($order->events()->latest('id')->first()?->actor_type)->toBeNull()
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(0)
        ->and(app(CustomerCapacity::class)->available($this->customer)->dirham())->toBe(792_000)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain($order->reference);
    Notification::assertSentTo($this->manager, OrderNotification::class, fn (OrderNotification $n): bool => $n->notice === OrderNotice::AutoRejected);
});

it('leaves answered orders alone', function (): void {
    $order = AcceptOrder::run($this->manager, Orders::place($this->customer, $this->branch, $this->phone));
    $this->travel(30)->hours();

    expect(AutoRejectOverdueOrders::run())->toBe(0)->and($order->refresh()->status->getValue())->toBe('accepted');
});

it('warns once when less than 2 hours are left', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);

    expect(RemindOrderDeadlines::run())->toBe(0);
    $this->travel(22 * 60 + 5)->minutes();

    expect(RemindOrderDeadlines::run())->toBe(1)
        ->and(RemindOrderDeadlines::run())->toBe(0)
        ->and($order->events()->where('type', OrderEventType::DeadlineReminded)->count())->toBe(1);
    Notification::assertSentTo($this->manager, OrderNotification::class, fn (OrderNotification $n): bool => $n->notice === OrderNotice::DeadlineNear);
});

it('prepares, marks ready with an SMS, and hands over through the delivery contract (MW-3.3)', function (): void {
    Event::fake([OrderDelivered::class]);
    $order = AcceptOrder::run($this->manager, Orders::place($this->customer, $this->branch, $this->phone));

    expect(fn () => MarkOrderDelivered::run($order))->toThrow(OrderRefusal::class, 'transition_not_allowed');

    expect(StartPreparingOrder::run($this->manager, $order)->status)->toBeInstanceOf(Preparing::class);
    $ready = MarkOrderReady::run($this->manager, $order);
    expect($ready->status)->toBeInstanceOf(Ready::class)
        ->and($ready->ready_at)->not->toBeNull()
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('جاهز');

    $delivered = MarkOrderDelivered::run($ready);
    $stock = Orders::stock($this->phone, $this->branch);

    expect($delivered->status)->toBeInstanceOf(Delivered::class)
        ->and($stock->reserved)->toBe(0)
        ->and($stock->quantity)->toBe(4)
        ->and(JournalEntry::query()->whereMorphedTo('source', $order)->where('event_type', LedgerEventType::Delivery)->count())->toBe(1)
        ->and(MarkOrderDelivered::run($delivered)->status)->toBeInstanceOf(Delivered::class);
    Event::assertDispatchedTimes(OrderDelivered::class, 1);
});

it('refuses preparing or readying an order that was not accepted', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);

    expect(fn () => StartPreparingOrder::run($this->manager, $order))->toThrow(OrderRefusal::class, 'transition_not_allowed')
        ->and(fn () => MarkOrderReady::run($this->manager, $order))->toThrow(OrderRefusal::class, 'transition_not_allowed')
        ->and($order->refresh()->status)->toBeInstanceOf(NewOrder::class);
});

it('keeps counting for an order held before acceptance, except while the bank deadline is paused', function (): void {
    $stockHeld = Orders::place($this->customer, $this->branch, $this->phone);
    $this->travel(1)->minutes();
    $bankHeld = Orders::place($this->customer, $this->branch, Orders::headphones($this->branch));
    app(OrderHolds::class)->hold(OrderLifecycle::lock($stockHeld), OrderHoldReason::OutOfStock);
    app(OrderHolds::class)->hold(OrderLifecycle::lock($bankHeld), OrderHoldReason::BankUnreachable);

    $this->travel(25)->hours();

    expect(AutoRejectOverdueOrders::run())->toBe(1)
        ->and($stockHeld->refresh()->status)->toBeInstanceOf(AutoRejected::class)
        ->and($bankHeld->refresh()->status->getValue())->toBe('on_hold');
});
