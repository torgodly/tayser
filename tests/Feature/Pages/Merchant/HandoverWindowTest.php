<?php

declare(strict_types=1);

use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\PaymentType;
use App\Models\Branch;
use App\States\Orders\OrderStatus\Delivered;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
});

it('previews the order for a correct code, then hands it over', function (): void {
    $order = Fulfilment::readyOrder($this->manager, $this->branch, fulfilment: FulfilmentMethod::Pickup);
    $code = Fulfilment::code($order);

    $this->actingAs($this->seller)->postJson(route('merchant.handover.preview'), ['code' => $code])
        ->assertOk()
        ->assertJsonPath('order.reference', $order->reference)
        ->assertJsonPath('order.cash_to_collect_amount', null)
        ->assertJsonMissingPath('order.customer.id')
        ->assertJsonMissingPath('order.code');

    $this->postJson(route('merchant.handover.store'), ['code' => $code])
        ->assertOk()
        ->assertJsonPath('order.public_id', $order->public_id);

    expect($order->refresh()->status)->toBeInstanceOf(Delivered::class);
});

it('shows the cash to collect for a cash order', function (): void {
    $order = Fulfilment::readyOrder($this->manager, $this->branch, paymentType: PaymentType::Cash, fulfilment: FulfilmentMethod::Pickup);

    $this->actingAs($this->seller)->postJson(route('merchant.handover.preview'), ['code' => Fulfilment::code($order)])
        ->assertOk()
        ->assertJsonPath('order.cash_to_collect_amount', $order->total_amount);
});

it('answers refusals with their reason: wrong code with attempts left, then locked', function (): void {
    $order = Fulfilment::readyOrder($this->manager, $this->branch, fulfilment: FulfilmentMethod::Pickup);
    $wrong = Fulfilment::code($order) === '1111' ? '2222' : '1111';

    $this->actingAs($this->seller)->postJson(route('merchant.handover.preview'), ['code' => $wrong])
        ->assertStatus(409)
        ->assertJsonPath('reason', 'code_invalid')
        ->assertJsonPath('details.attempts', 2);

    $this->postJson(route('merchant.handover.preview'), ['code' => $wrong]);
    $this->postJson(route('merchant.handover.preview'), ['code' => $wrong])
        ->assertStatus(409)
        ->assertJsonPath('reason', 'code_locked')
        ->assertJsonPath('details.minutes', 15);
});

it('names the other branch for its order\'s code, and the owner hands over at the order\'s branch', function (): void {
    $other = Branch::factory()->for($this->branch->merchant)->create(['name' => 'فرع الظهرة']);
    $theirManager = staffMember(MerchantRole::BranchManager, branch: $other);
    $order = Fulfilment::readyOrder($theirManager, $other, fulfilment: FulfilmentMethod::Pickup);
    $code = Fulfilment::code($order);

    $this->actingAs($this->seller)->postJson(route('merchant.handover.preview'), ['code' => $code])
        ->assertStatus(409)
        ->assertJsonPath('reason', 'other_branch')
        ->assertJsonPath('details.branch', 'فرع الظهرة');

    $this->actingAs(staffMember(MerchantRole::Owner, $this->branch->merchant))
        ->postJson(route('merchant.handover.preview'), ['code' => $code])
        ->assertOk()
        ->assertJsonPath('order.branch.name', 'فرع الظهرة');
});

it('validates the code', function (): void {
    $this->actingAs($this->seller)->postJson(route('merchant.handover.preview'), [])->assertUnprocessable()->assertJsonValidationErrors('code');
});
