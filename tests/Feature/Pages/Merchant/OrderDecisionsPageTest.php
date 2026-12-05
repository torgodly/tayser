<?php

declare(strict_types=1);

use App\Actions\Orders\AcceptOrder;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderRejectionReason;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Settings\OperationsSettings;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\States\Orders\OrderStatus\Preparing;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\Rejected;
use App\Support\Orders\OrderHolds;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->headphones = Orders::headphones($this->branch);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->order = Orders::place(Orders::customer(), $this->branch, $this->phone, $this->headphones);
    $this->panel = route('merchant.orders', ['order' => $this->order->public_id]);
});

it('accepts, starts preparing and marks ready from the panel (MW-3.2, MW-3.3)', function (): void {
    $this->actingAs($this->manager)->from($this->panel)->post(route('merchant.orders.acceptance.store', $this->order))
        ->assertRedirect($this->panel)->assertSessionHasNoErrors()->assertInertiaFlash('order_result', ['kind' => 'accepted']);
    expect($this->order->refresh()->status)->toBeInstanceOf(Accepted::class);

    $this->from($this->panel)->post(route('merchant.orders.preparation.store', $this->order))->assertInertiaFlash('order_result', ['kind' => 'preparing']);
    expect($this->order->refresh()->status)->toBeInstanceOf(Preparing::class);

    $this->from($this->panel)->post(route('merchant.orders.ready.store', $this->order))->assertInertiaFlash('order_result', ['kind' => 'ready']);
    expect($this->order->refresh()->status)->toBeInstanceOf(Ready::class);
});

it('holds an order that sold out instead of accepting it, and says why', function (): void {
    BranchStock::query()->whereBelongsTo($this->branch)->update(['is_available' => false]);

    $this->actingAs($this->manager)->from($this->panel)->post(route('merchant.orders.acceptance.store', $this->order))
        ->assertRedirect($this->panel)->assertSessionHasErrors('order');
    expect($this->order->refresh()->status)->toBeInstanceOf(OnHold::class)
        ->and($this->order->hold_reason)->toBe(OrderHoldReason::OutOfStock);
});

it('partly accepts with a reason per rejected line and refuses rejecting every line', function (): void {
    $headphones = $this->order->items()->where('name', 'سماعات JBL')->sole();
    $phone = $this->order->items()->where('name', 'سامسونج Galaxy A55')->sole();
    $this->actingAs($this->manager)->from($this->panel);

    $this->post(route('merchant.orders.partial-acceptance.store', $this->order), ['items' => [
        ['item' => $headphones->public_id, 'reason' => 'out_of_stock'], ['item' => $phone->public_id, 'reason' => 'defective'],
    ]])->assertSessionHasErrors('order');
    $this->post(route('merchant.orders.partial-acceptance.store', $this->order), ['items' => [['item' => $headphones->public_id, 'reason' => 'price_error']]])
        ->assertSessionHasErrors('items.0.reason');

    $this->post(route('merchant.orders.partial-acceptance.store', $this->order), ['items' => [['item' => $headphones->public_id, 'reason' => 'out_of_stock']]])
        ->assertSessionHasNoErrors()->assertInertiaFlash('order_result', ['kind' => 'partial']);
    expect($this->order->refresh()->status)->toBeInstanceOf(PartiallyRejected::class)
        ->and($headphones->refresh()->rejection_reason)->toBe(OrderRejectionReason::OutOfStock);
});

it('rejects with one of Figma\'s reasons; another reason needs a note', function (): void {
    $this->actingAs($this->manager)->from($this->panel);

    $this->post(route('merchant.orders.rejection.store', $this->order), ['reason' => 'other', 'note' => 'لا'])->assertSessionHasErrors('reason');
    $this->post(route('merchant.orders.rejection.store', $this->order), ['reason' => 'price_error'])->assertSessionHasErrors('reason');
    $this->post(route('merchant.orders.rejection.store', $this->order), ['reason' => 'no_delivery_area'])
        ->assertSessionHasNoErrors()->assertInertiaFlash('order_result', ['kind' => 'rejected']);

    expect($this->order->refresh()->status)->toBeInstanceOf(Rejected::class)
        ->and($this->order->rejection_reason)->toBe(OrderRejectionReason::NoDeliveryArea);
});

it('refuses every decision once the deadline has passed', function (): void {
    $this->travelTo($this->order->respond_by->addMinute());
    $this->actingAs($this->manager)->from($this->panel);

    $this->post(route('merchant.orders.acceptance.store', $this->order))->assertSessionHasErrors(['order' => __('orders.refusals.deadline_passed')]);
    $this->post(route('merchant.orders.rejection.store', $this->order), ['reason' => 'out_of_stock'])->assertSessionHasErrors('order');
    expect($this->order->refresh()->status)->toBeInstanceOf(NewOrder::class);
});

it('transfers a new order to another branch with the stock, and back to the list when it leaves the manager\'s branch', function (): void {
    $dhahra = Branch::factory()->for($this->branch->merchant)->create(['name' => 'فرع الظهرة']);

    foreach ([$this->phone, $this->headphones] as $variant) {
        $stock = new BranchStock(['quantity' => 3]);
        $stock->variant()->associate($variant);
        $stock->branch()->associate($dhahra)->save();
    }

    $this->actingAs($this->manager)->from($this->panel)->post(route('merchant.orders.transfer.store', $this->order), ['branch' => $this->branch->public_id])
        ->assertSessionHasErrors('order');

    $this->post(route('merchant.orders.transfer.store', $this->order), ['branch' => $dhahra->public_id])
        ->assertRedirect(route('merchant.orders'))
        ->assertInertiaFlash('order_result.kind', 'transferred')
        ->assertInertiaFlash('order_result.branch', 'فرع الظهرة');
    expect($this->order->refresh()->branch_id)->toBe($dhahra->id);
});

it('retries a plan the bank could not pin: the order is new again', function (): void {
    DB::transaction(fn () => app(OrderHolds::class)->hold(OrderLifecycle::lock($this->order), OrderHoldReason::BankUnreachable));

    $this->actingAs($this->manager)->from($this->panel)->post(route('merchant.orders.resumption.store', $this->order))
        ->assertSessionHasNoErrors()->assertInertiaFlash('order_result', ['kind' => 'resumed']);
    expect($this->order->refresh()->status)->toBeInstanceOf(NewOrder::class);
});

it('keeps decisions to the order\'s own store and to those who may answer', function (): void {
    OperationsSettings::fake(['sellers_respond_to_orders' => false]);
    $this->actingAs(staffMember(MerchantRole::Owner, Orders::branch()->merchant))
        ->post(route('merchant.orders.acceptance.store', $this->order))->assertNotFound();
    $this->actingAs(staffMember(MerchantRole::Seller, branch: $this->branch))
        ->post(route('merchant.orders.rejection.store', $this->order), ['reason' => 'out_of_stock'])->assertForbidden();

    AcceptOrder::run($this->manager, $this->order);
    $this->actingAs($this->manager)->from($this->panel)->post(route('merchant.orders.acceptance.store', $this->order))->assertSessionHasErrors('order');
});

it('accepts the selected orders one by one: a held one never stops the others', function (): void {
    $second = Orders::place(Orders::customer(), $this->branch, $this->headphones);
    $held = Orders::place(Orders::customer(), $this->branch, $this->headphones);
    DB::transaction(fn () => app(OrderHolds::class)->hold(OrderLifecycle::lock($held), OrderHoldReason::BankUnreachable));

    $this->actingAs($this->manager)->from(route('merchant.orders'))
        ->post(route('merchant.orders.acceptances.store'), ['orders' => [$this->order->public_id, $second->public_id, $held->public_id]])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('order_result', [
            'kind' => 'bulk_accepted',
            'accepted' => [(string) $this->order->reference, (string) $second->reference],
            'held' => [['reference' => (string) $held->reference, 'reason' => 'bank_unreachable']],
            'refused' => [],
        ]);
    expect($second->refresh()->status)->toBeInstanceOf(Accepted::class);
});
