<?php

declare(strict_types=1);

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\NotifyOrderTeam;
use App\Actions\Orders\RejectOrder;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderNotice;
use App\Enums\Orders\OrderRejectionReason;
use App\Models\Branch;
use App\Models\Order;
use App\Notifications\Orders\OrderNotification;
use App\Settings\OperationsSettings;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\Rejected;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Orders;

/**
 * The operations setting `sellers_respond_to_orders` (default on, ADR 0006 «Operations settings»):
 * sellers answer their branch's orders as Figma draws it, or only read them when it is off.
 */
beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->customer = Orders::customer();
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->order = Orders::place($this->customer, $this->branch, $this->phone);
});

it('lets sellers answer their branch\'s orders by default', function (): void {
    expect(app(OperationsSettings::class)->sellers_respond_to_orders)->toBeTrue()
        ->and(AcceptOrder::run($this->seller, $this->order)->status)->toBeInstanceOf(Accepted::class);

    $other = Orders::place($this->customer, $this->branch, $this->phone);
    $this->actingAs($this->seller)->post(route('merchant.orders.rejection.store', $other), ['reason' => OrderRejectionReason::OutOfStock->value])
        ->assertSessionHasNoErrors();
    expect($other->refresh()->status)->toBeInstanceOf(Rejected::class);
});

it('gives sellers the respond ability on the orders page from the policy, both ways', function (bool $responds): void {
    OperationsSettings::fake(['sellers_respond_to_orders' => $responds]);

    $this->actingAs($this->seller)->get(route('merchant.orders', ['order' => $this->order->public_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('can.respond', $responds)->where('can.financials', false));
})->with([true, false]);

it('keeps sellers to reading orders when the setting is off', function (): void {
    OperationsSettings::fake(['sellers_respond_to_orders' => false]);

    expect(fn () => AcceptOrder::run($this->seller, $this->order))->toThrow(AuthorizationException::class)
        ->and(fn () => RejectOrder::run($this->seller, $this->order, OrderRejectionReason::OutOfStock))->toThrow(AuthorizationException::class);

    $this->actingAs($this->seller)->post(route('merchant.orders.acceptance.store', $this->order))->assertForbidden();
});

it('never lets a seller answer another branch\'s order', function (): void {
    $elsewhere = Order::factory()->for(Branch::factory()->for($this->branch->merchant)->create())->create();

    expect(fn () => AcceptOrder::run($this->seller, $elsewhere))
        ->toThrow(fn (AuthorizationException $e) => expect($e->status())->toBe(404));
});

it('tells the branch\'s sellers about new orders only while they may answer', function (bool $responds): void {
    OperationsSettings::fake(['sellers_respond_to_orders' => $responds]);
    $manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    Notification::fake(); // forget the placement's own notices

    NotifyOrderTeam::run($this->order, OrderNotice::NewOrder);

    Notification::assertSentTo($manager, OrderNotification::class);
    $responds
        ? Notification::assertSentTo($this->seller, OrderNotification::class)
        : Notification::assertNotSentTo($this->seller, OrderNotification::class);
})->with([true, false]);
