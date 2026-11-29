<?php

declare(strict_types=1);

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\CancelOrderByCustomer;
use App\Actions\Orders\ContinueLapsedPartialOrders;
use App\Actions\Orders\ContinuePartialOrder;
use App\Actions\Orders\PartiallyAcceptOrder;
use App\Actions\Orders\RejectOrder;
use App\Contracts\Customers\CustomerCapacity;
use App\Data\Orders\ItemRejection;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Orders\OrderItemStatus;
use App\Enums\Orders\OrderNotice;
use App\Enums\Orders\OrderRejectionReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\AuditEntry;
use App\Models\JournalEntry;
use App\Models\OrderItem;
use App\Notifications\Orders\OrderNotification;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\CancelledByCustomer;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\States\Orders\OrderStatus\Rejected;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->headphones = Orders::headphones($this->branch);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->customer = Orders::customer();
});

it('accepts the whole order: keeps the reservation and hold, posts the sale, texts the customer and audits (GS5-01)', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);

    $accepted = AcceptOrder::run($this->manager, $order);

    expect($accepted->status)->toBeInstanceOf(Accepted::class)
        ->and($accepted->accepted_by_id)->toBe($this->manager->id)
        ->and($accepted->items()->sole()->status)->toBe(OrderItemStatus::Accepted)
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(1)
        ->and(app(CustomerCapacity::class)->available($this->customer)->dirham())->toBe(417_000)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain($order->reference)
        ->and(AuditEntry::query()->where('event', AuditEvent::OrderAccepted->value)->count())->toBe(1);

    $sale = JournalEntry::query()->whereMorphedTo('source', $order)->where('event_type', LedgerEventType::Sale)->sole();
    expect((int) $sale->lines()->sum('debit_amount'))->toBe(4_500_000);
});

it('refuses accepting twice and other illegal moves', function (): void {
    $order = AcceptOrder::run($this->manager, Orders::place($this->customer, $this->branch, $this->phone));

    expect(fn () => AcceptOrder::run($this->manager, $order))->toThrow(OrderRefusal::class, 'transition_not_allowed')
        ->and(fn () => RejectOrder::run($this->manager, $order, OrderRejectionReason::OutOfStock))->toThrow(OrderRefusal::class, 'transition_not_allowed')
        ->and(fn () => CancelOrderByCustomer::run($this->customer, $order))->toThrow(OrderRefusal::class, 'transition_not_allowed');
});

it('partly accepts: releases the rejected line and recalculates the installment (GS5-03)', function (): void {
    $this->freezeSecond();
    $order = Orders::place($this->customer, $this->branch, $this->phone, $this->headphones);
    $rejected = $order->items()->where('name', 'سماعات JBL')->sole();

    $partial = PartiallyAcceptOrder::run($this->manager, $order, [new ItemRejection($rejected, OrderRejectionReason::OutOfStock)]);

    expect($partial->status)->toBeInstanceOf(PartiallyRejected::class)
        ->and($partial->total_amount)->toBe(4_500_000)
        ->and($partial->monthly_amount)->toBe(375_000)
        ->and($partial->customer_decision_by?->equalTo(now()->addHours(24)))->toBeTrue()
        ->and($rejected->refresh()->status)->toBe(OrderItemStatus::Rejected)
        ->and(Orders::stock($this->headphones, $this->branch)->reserved)->toBe(0)
        ->and(app(CustomerCapacity::class)->available($this->customer)->dirham())->toBe(417_000)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('375.00')
        ->and(JournalEntry::query()->whereMorphedTo('source', $order)->exists())->toBeFalse();

    $continued = ContinuePartialOrder::run($this->customer, $partial);
    expect($continued->status)->toBeInstanceOf(Accepted::class)
        ->and((int) JournalEntry::query()->whereMorphedTo('source', $order)->sole()->lines()->sum('debit_amount'))->toBe(4_500_000);
    Notification::assertSentTo($this->manager, OrderNotification::class, fn (OrderNotification $n): bool => $n->notice === OrderNotice::CustomerContinued);
});

it('lets the customer cancel a partly accepted order, and continues it after 24 hours of silence', function (): void {
    $first = Orders::place($this->customer, $this->branch, $this->phone, $this->headphones);
    PartiallyAcceptOrder::run($this->manager, $first, [new ItemRejection($first->items()->where('name', 'سماعات JBL')->sole(), OrderRejectionReason::OutOfStock)]);

    $cancelled = CancelOrderByCustomer::run($this->customer, $first);
    expect($cancelled->status)->toBeInstanceOf(CancelledByCustomer::class)
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(0)
        ->and(app(CustomerCapacity::class)->available($this->customer)->dirham())->toBe(792_000);

    $this->travel(1)->minutes();
    $second = Orders::place($this->customer, $this->branch, $this->phone, $this->headphones);
    PartiallyAcceptOrder::run($this->manager, $second, [new ItemRejection($second->items()->where('name', 'سماعات JBL')->sole(), OrderRejectionReason::OutOfStock)]);

    expect(ContinueLapsedPartialOrders::run())->toBe(0);
    $this->travel(25)->hours();
    expect(ContinueLapsedPartialOrders::run())->toBe(1)
        ->and($second->refresh()->status)->toBeInstanceOf(Accepted::class)
        ->and(ContinueLapsedPartialOrders::run())->toBe(0);
});

it('refuses a partial acceptance that keeps or rejects everything, or names another order\'s line', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone, $this->headphones);
    $all = $order->items->map(fn (OrderItem $item): ItemRejection => new ItemRejection($item, OrderRejectionReason::OutOfStock))->all();
    $foreign = OrderItem::factory()->create();

    expect(fn () => PartiallyAcceptOrder::run($this->manager, $order, []))->toThrow(OrderRefusal::class, 'partial_needs_both')
        ->and(fn () => PartiallyAcceptOrder::run($this->manager, $order, $all))->toThrow(OrderRefusal::class, 'partial_needs_both')
        ->and(fn () => PartiallyAcceptOrder::run($this->manager, $order, [new ItemRejection($foreign, OrderRejectionReason::OutOfStock)]))->toThrow(OrderRefusal::class, 'item_not_in_order')
        ->and(fn () => PartiallyAcceptOrder::run($this->manager, $order, [new ItemRejection($order->items[0], OrderRejectionReason::NoReply)]))->toThrow(OrderRefusal::class, 'reason_not_allowed');
});

it('rejects the whole order with a reason: stock and capacity come back and the sale is not posted (GS5-04)', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);

    $rejected = RejectOrder::run($this->manager, $order, OrderRejectionReason::NoDeliveryArea);

    expect($rejected->status)->toBeInstanceOf(Rejected::class)
        ->and($rejected->rejection_reason)->toBe(OrderRejectionReason::NoDeliveryArea)
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(0)
        ->and(app(CustomerCapacity::class)->available($this->customer)->dirham())->toBe(792_000)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('لا نوصل إلى هذه المنطقة')
        ->and(AuditEntry::query()->where('event', AuditEvent::OrderRejected->value)->count())->toBe(1);
});

it('needs a note for "other" and refuses system reasons', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);

    expect(fn () => RejectOrder::run($this->manager, $order, OrderRejectionReason::Other, ' '))->toThrow(OrderRefusal::class, 'note_required')
        ->and(fn () => RejectOrder::run($this->manager, $order, OrderRejectionReason::NoReply))->toThrow(OrderRefusal::class, 'reason_not_allowed')
        ->and(RejectOrder::run($this->manager, $order, OrderRejectionReason::Other, 'الزبون طلب لون آخر')->rejection_note)->toBe('الزبون طلب لون آخر');
});

it('lets the customer cancel before acceptance and tells the merchant', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);

    expect(fn () => CancelOrderByCustomer::run(Orders::customer(), $order))->toThrow(AuthorizationException::class);

    CancelOrderByCustomer::run($this->customer, $order);
    Notification::assertSentTo($this->manager, OrderNotification::class, fn (OrderNotification $n): bool => $n->notice === OrderNotice::CustomerCancelled);
    expect($order->refresh()->events()->count())->toBe(2);
});
