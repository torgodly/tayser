<?php

declare(strict_types=1);

use App\Enums\Fulfilment\CashCollectionStatus;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\PaymentType;
use App\Exports\Fulfilment\DeliveryBoardExport;
use App\Models\CashCollection;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\TayserOrganization;
use App\States\Fulfilment\DeliveryStatus\Assigned;
use App\States\Fulfilment\DeliveryStatus\Returned;
use App\States\Orders\OrderStatus\Delivered;
use App\States\Orders\OrderStatus\DeliveryFailed;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\WithDriver;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->merchant = $this->branch->merchant;
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->order = Fulfilment::readyOrder($this->manager, $this->branch);
    $this->driver = Fulfilment::driver($this->branch);
    $this->panel = route('merchant.delivery', ['order' => $this->order->public_id]);
});

it('shows the board with explicit fields, the deferred KPI counts and the active drivers', function (): void {
    $this->actingAs($this->manager)->get(route('merchant.delivery'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/delivery')
            ->where('can.drivers', true)
            ->where('branch.name', $this->branch->name)
            ->where('active_drivers', 1)
            ->where('orders.meta.total', 1)
            ->has('orders.data.0', fn (Assert $row): Assert => $row
                ->where('public_id', $this->order->public_id)
                ->where('tab', 'awaiting_driver')
                ->where('items', ['سامسونج Galaxy A55'])
                ->where('customer.phone', fn (string $phone): bool => str_contains($phone, '•••'))
                ->missing('id')->missing('rate_bps')->missing('merchant_net_amount')
                ->etc())
            ->missing('counts')
            ->where('delivery', null)
            ->loadDeferredProps(fn (Assert $reload): Assert => $reload
                ->where('counts.awaiting_driver', 1)->where('counts.with_driver', 0)->where('counts.cash_with_drivers_amount', 0)));
});

it('filters by tab, search, pickup or delivery and the day it became ready', function (): void {
    $this->actingAs($this->manager);

    $this->get(route('merchant.delivery', ['tab' => 'with_driver']))->assertInertia(fn (Assert $page): Assert => $page->where('filters.tab', 'with_driver')->where('orders.meta.total', 0));
    $this->get(route('merchant.delivery', ['search' => $this->order->reference]))->assertInertia(fn (Assert $page): Assert => $page->where('orders.meta.total', 1));
    $this->get(route('merchant.delivery', ['fulfilment' => 'pickup']))->assertInertia(fn (Assert $page): Assert => $page->where('orders.meta.total', 0));
    $this->get(route('merchant.delivery', ['from' => now()->subDays(3)->toDateString(), 'to' => now()->subDays(2)->toDateString()]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('orders.meta.total', 0));
    $this->get(route('merchant.delivery', ['from' => now()->subDay()->toDateString(), 'tab' => 'bogus']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.tab', null)->where('orders.meta.total', 1));
});

it('opens the order panel with its lines, attempts and the drivers it can go to, never the code', function (): void {
    Fulfilment::code($this->order);

    $this->actingAs($this->manager)->get($this->panel)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('delivery.public_id', $this->order->public_id)
            ->where('delivery.tab', 'awaiting_driver')
            ->where('delivery.items.0.name', 'سامسونج Galaxy A55')
            ->where('delivery.drivers.0.public_id', $this->driver->public_id)
            ->where('delivery.drivers.0.short_name', 'فرج ك.')
            ->has('delivery.pickup_code.attempts_left')
            ->missing('delivery.pickup_code.code')
            ->missing('delivery.drivers.0.id'));
});

it('lets sellers work the board but not the driver registry, and hides other stores', function (): void {
    $this->actingAs($this->seller)->get(route('merchant.delivery'))->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('can.drivers', false));
    $this->get(route('merchant.delivery.drivers'))->assertForbidden();

    $elsewhere = Orders::branch();
    $other = Fulfilment::readyOrder(staffMember(MerchantRole::Owner, $elsewhere->merchant), $elsewhere);
    $this->actingAs($this->manager)->get(route('merchant.delivery', ['order' => $other->public_id]))->assertNotFound();
    $this->post(route('merchant.delivery.return.store', $other))->assertNotFound();
});

it('assigns a driver and sends the order out, telling the outcome of the text', function (): void {
    $this->actingAs($this->manager)->from($this->panel);
    $outsider = Fulfilment::driver(Orders::branch(), 'سالم الفيتوري');

    $this->post(route('merchant.delivery.driver.store', $this->order), ['driver' => $outsider->public_id])->assertNotFound();
    $this->post(route('merchant.delivery.driver.store', $this->order), ['driver' => $this->driver->public_id])
        ->assertRedirect($this->panel)->assertSessionHasNoErrors()
        ->assertInertiaFlash('delivery_result.kind', 'assigned')
        ->assertInertiaFlash('delivery_result.driver.short_name', 'فرج ك.');
    $attempt = Delivery::query()->whereBelongsTo($this->order)->sole();
    expect($attempt->status)->toBeInstanceOf(Assigned::class);

    $this->post(route('merchant.delivery.text.store', $attempt))->assertInertiaFlash('delivery_result.kind', 'assigned');
    $this->post(route('merchant.delivery.dispatch.store', $attempt))->assertInertiaFlash('delivery_result.kind', 'dispatched');
    expect($this->order->refresh()->status)->toBeInstanceOf(WithDriver::class);
});

it('records a failure with Figma\'s reasons, then the second attempt; another failure returns it to the branch', function (): void {
    $attempt = Fulfilment::outWithDriver($this->manager, $this->order, $this->driver);
    $this->actingAs($this->manager)->from($this->panel);

    $this->post(route('merchant.delivery.failure.store', $attempt), ['reason' => 'vehicle_issue'])->assertSessionHasErrors('reason');
    $this->post(route('merchant.delivery.failure.store', $attempt), ['reason' => 'other'])->assertSessionHasErrors('note');
    $this->post(route('merchant.delivery.failure.store', $attempt), ['reason' => 'customer_unreachable'])
        ->assertInertiaFlash('delivery_result.kind', 'failed')->assertInertiaFlash('delivery_result.attempt_no', 1);
    expect($this->order->refresh()->status)->toBeInstanceOf(DeliveryFailed::class);

    $this->post(route('merchant.delivery.reschedule.store', $attempt), ['scheduled_for' => now()->addDays(9)->toIso8601String()])->assertSessionHasErrors('scheduled_for');
    $this->post(route('merchant.delivery.reschedule.store', $attempt), ['scheduled_for' => now()->addDay()->toIso8601String()])
        ->assertInertiaFlash('delivery_result.kind', 'rescheduled')->assertInertiaFlash('delivery_result.attempt_no', 2);
    expect($this->order->refresh()->status)->toBeInstanceOf(Ready::class);

    $second = Fulfilment::outWithDriver($this->manager, $this->order->refresh(), $this->driver);
    $this->post(route('merchant.delivery.failure.store', $second), ['reason' => 'wrong_address'])
        ->assertInertiaFlash('delivery_result.kind', 'returned_after_two')->assertInertiaFlash('delivery_result.branch', $this->branch->name);
    expect($second->refresh()->status)->toBeInstanceOf(Returned::class)->and($second->pickup_by)->not->toBeNull();
});

it('turns a delivery into a pickup at the branch when there is no driver', function (): void {
    $this->actingAs($this->manager)->from($this->panel)->post(route('merchant.delivery.return.store', $this->order))
        ->assertInertiaFlash('delivery_result.kind', 'returned');
    expect(Delivery::query()->whereBelongsTo($this->order)->sole()->status)->toBeInstanceOf(Returned::class);
});

it('hands over with the code the driver relays; a wrong code says so', function (): void {
    Fulfilment::outWithDriver($this->manager, $this->order, $this->driver);
    $code = Fulfilment::code($this->order);
    $this->actingAs($this->manager)->from($this->panel);

    $this->post(route('merchant.delivery.handover.store', $this->order), ['code' => $code === '0000' ? '1111' : '0000'])->assertSessionHasErrors('code');
    $this->post(route('merchant.delivery.handover.store', $this->order), ['code' => $code])
        ->assertInertiaFlash('delivery_result.kind', 'delivered')->assertInertiaFlash('delivery_result.cash_amount', null);
    expect($this->order->refresh()->status)->toBeInstanceOf(Delivered::class);
});

it('confirms the cash a driver hands over, in full or with a difference on the driver', function (): void {
    TayserOrganization::factory()->create();
    $cashOrder = fn (): Order => Fulfilment::readyOrder($this->manager, $this->branch, paymentType: PaymentType::Cash);
    $deliver = function (Order $order): CashCollection {
        Fulfilment::outWithDriver($this->manager, $order, $this->driver);
        $this->actingAs($this->manager)->post(route('merchant.delivery.handover.store', $order), ['code' => Fulfilment::code($order)])
            ->assertSessionHasNoErrors()->assertInertiaFlash('delivery_result.cash_amount', $order->total_amount);

        return CashCollection::query()->whereBelongsTo($order)->sole();
    };
    $full = $deliver($cashOrder());
    $short = $deliver($cashOrder());

    $this->post(route('merchant.delivery.cash.store', $full), ['received_amount' => 'abc'])->assertSessionHasErrors('received_amount');
    $this->post(route('merchant.delivery.cash.store', $full), ['received_amount' => number_format($full->expected_amount / 1000, 2, '.', '')])
        ->assertInertiaFlash('delivery_result.kind', 'cash_received');
    $this->post(route('merchant.delivery.cash.store', $short), ['received_amount' => number_format(($short->expected_amount - 110_000) / 1000, 2, '.', '')])
        ->assertInertiaFlash('delivery_result.kind', 'cash_discrepancy')->assertInertiaFlash('delivery_result.cash_shortfall', 110_000)->assertInertiaFlash('delivery_result.cash_surplus', 0);
    expect($full->refresh()->status)->toBe(CashCollectionStatus::Received)->and($short->refresh()->status)->toBe(CashCollectionStatus::Discrepancy);
});

it('exports the board as filtered', function (): void {
    Excel::fake();

    $this->actingAs($this->manager)->get(route('merchant.delivery.export', ['tab' => 'awaiting_driver']))->assertOk();
    Excel::assertDownloaded('tayser-delivery-'.now('Africa/Tripoli')->format('Y-m-d').'.xlsx', function (DeliveryBoardExport $export): bool {
        $rows = iterator_to_array($export->generator(), false);

        return count($rows) === 1 && $rows[0][0] === $this->order->reference && str_contains($rows[0][3], '•••');
    });
});

it('lists a pickup ready at the branch as «في الفرع»', function (): void {
    Fulfilment::readyOrder($this->manager, $this->branch, fulfilment: FulfilmentMethod::Pickup);

    $this->actingAs($this->owner)->get(route('merchant.delivery', ['tab' => 'in_branch']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('orders.meta.total', 1)->where('orders.data.0.tab', 'in_branch')->where('branch', null));
});
