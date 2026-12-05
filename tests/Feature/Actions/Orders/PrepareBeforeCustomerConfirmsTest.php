<?php

declare(strict_types=1);

use App\Actions\Orders\CancelOrderByCustomer;
use App\Actions\Orders\ContinueLapsedPartialOrders;
use App\Actions\Orders\ContinuePartialOrder;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\Orders\PartiallyAcceptOrder;
use App\Actions\Orders\StartPreparingOrder;
use App\Data\Orders\ItemRejection;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Orders\OrderRejectionReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\JournalEntry;
use App\Models\Order;
use App\Settings\OperationsSettings;
use App\States\Orders\OrderStatus\CancelledByCustomer;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\States\Orders\OrderStatus\Preparing;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Orders;

/**
 * MW-3.2 «بدء التجهيز» after a partial acceptance, behind the operations setting `prepare_before_customer_confirms` (owner decision 2026-12-05).
 */
beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->customer = Orders::customer();
    $this->phone = Orders::phone($this->branch);
    $this->headphones = Orders::headphones($this->branch);
    $order = Orders::place($this->customer, $this->branch, $this->phone, $this->headphones);
    $this->order = PartiallyAcceptOrder::run($this->manager, $order, [new ItemRejection($order->items()->where('name', 'سماعات JBL')->sole(), OrderRejectionReason::OutOfStock)]);
    $this->sales = fn (Order $order): int => JournalEntry::query()->whereMorphedTo('source', $order)->where('event_type', LedgerEventType::Sale)->count();
});

it('waits for the customer by default: a partly accepted order cannot start preparing', function (): void {
    expect(fn () => StartPreparingOrder::run($this->manager, $this->order))->toThrow(OrderRefusal::class)
        ->and($this->order->refresh()->status)->toBeInstanceOf(PartiallyRejected::class);
});

it('prepares before the customer confirms when the flag is on, and posts the sale once they continue', function (): void {
    OperationsSettings::fake(['prepare_before_customer_confirms' => true]);

    $preparing = StartPreparingOrder::run($this->manager, $this->order);

    expect($preparing->status)->toBeInstanceOf(Preparing::class)
        ->and(($this->sales)($preparing))->toBe(0)
        ->and(fn () => MarkOrderReady::run($this->manager, $preparing))->toThrow(OrderRefusal::class);

    $continued = ContinuePartialOrder::run($this->customer, $preparing);

    expect($continued->status)->toBeInstanceOf(Preparing::class)
        ->and($continued->customer_decision_by)->toBeNull()
        ->and(($this->sales)($continued))->toBe(1);
});

it('still lets the customer cancel an order prepared early, or continues it after 24 hours of silence', function (): void {
    OperationsSettings::fake(['prepare_before_customer_confirms' => true]);
    $preparing = StartPreparingOrder::run($this->manager, $this->order);

    expect(CancelOrderByCustomer::run($this->customer, $preparing)->status)->toBeInstanceOf(CancelledByCustomer::class);

    $this->travel(1)->minutes();
    $order = Orders::place($this->customer, $this->branch, $this->phone, $this->headphones);
    $line = $order->items()->where('name', 'سماعات JBL')->sole();
    $lapsed = StartPreparingOrder::run($this->manager, PartiallyAcceptOrder::run($this->manager, $order, [new ItemRejection($line, OrderRejectionReason::OutOfStock)]));
    $this->travel(25)->hours();

    expect(ContinueLapsedPartialOrders::run())->toBe(1)
        ->and($lapsed->refresh()->customer_decision_by)->toBeNull()
        ->and(($this->sales)($lapsed))->toBe(1);
});

it('never lets the customer cancel an order in preparation they already confirmed', function (): void {
    OperationsSettings::fake(['prepare_before_customer_confirms' => true]);
    $order = ContinuePartialOrder::run($this->customer, StartPreparingOrder::run($this->manager, $this->order));

    expect(fn () => CancelOrderByCustomer::run($this->customer, $order))->toThrow(OrderRefusal::class);
});

it('tells the orders page whether «بدء التجهيز» is offered after a partial acceptance', function (bool $enabled): void {
    OperationsSettings::fake(['prepare_before_customer_confirms' => $enabled]);

    $this->actingAs($this->manager)->get(route('merchant.orders'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('can.prepare_partial', $enabled));
})->with([true, false]);

it('leaves an order prepared early cancellable once the setting is turned off again', function (): void {
    OperationsSettings::fake(['prepare_before_customer_confirms' => true]);
    $preparing = StartPreparingOrder::run($this->manager, $this->order);

    OperationsSettings::fake(['prepare_before_customer_confirms' => false]);

    expect(fn () => MarkOrderReady::run($this->manager, $preparing))->toThrow(OrderRefusal::class)
        ->and(CancelOrderByCustomer::run($this->customer, $preparing)->status)->toBeInstanceOf(CancelledByCustomer::class);
});
