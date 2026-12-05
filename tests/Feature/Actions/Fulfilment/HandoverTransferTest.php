<?php

declare(strict_types=1);

use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\TransferOrderForHandover;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\FulfilmentMethod;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\OrderEvent;
use App\Models\PickupCode;
use App\Settings\OperationsSettings;
use App\States\Orders\OrderStatus\Delivered;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->gurji = Orders::branch();
    $this->dahra = Branch::factory()->for($this->gurji->merchant)->create(['name' => 'فرع الظهرة']);
    $this->dahraManager = staffMember(MerchantRole::BranchManager, branch: $this->dahra);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->gurji);
    $this->order = Fulfilment::readyOrder($this->dahraManager, $this->dahra, fulfilment: FulfilmentMethod::Pickup);
    $this->variant = $this->order->items()->sole()->variant()->sole();
    $this->code = Fulfilment::code($this->order);
});

it('moves a ready order to the branch where its code was entered, then hands it over there (M07)', function (): void {
    BranchStock::factory()->for($this->variant, 'variant')->for($this->gurji)->create(['quantity' => 3]);

    $moved = TransferOrderForHandover::run($this->seller, $this->gurji, $this->code);

    expect($moved->branch_id)->toBe($this->gurji->id)
        ->and(Orders::stock($this->variant, $this->gurji)->reserved)->toBe(1)
        ->and(Orders::stock($this->variant, $this->dahra)->reserved)->toBe(0)
        ->and(OrderEvent::query()->whereBelongsTo($moved)->where('type', 'transferred_to_branch')->exists())->toBeTrue();

    $delivered = HandOverOrder::run($this->seller, $this->gurji, $this->code);

    expect($delivered->status)->toBeInstanceOf(Delivered::class)
        ->and(Orders::stock($this->variant, $this->gurji)->quantity)->toBe(2);
});

it('refuses when the product is not in stock at this branch, and changes nothing', function (): void {
    expect(fn () => TransferOrderForHandover::run($this->seller, $this->gurji, $this->code))
        ->toThrow(FulfilmentRefusal::class, 'transfer_unavailable');

    expect($this->order->refresh()->branch_id)->toBe($this->dahra->id)
        ->and(Orders::stock($this->variant, $this->dahra)->reserved)->toBe(1);
});

it('refuses a code that is used, locked or of an order out with a driver', function (): void {
    BranchStock::factory()->for($this->variant, 'variant')->for($this->gurji)->create(['quantity' => 3]);
    PickupCode::query()->whereBelongsTo($this->order)->update(['locked_until' => now()->addMinutes(10)]);

    expect(fn () => TransferOrderForHandover::run($this->seller, $this->gurji, $this->code))
        ->toThrow(FulfilmentRefusal::class, 'not_handoverable');
    expect($this->order->refresh()->branch_id)->toBe($this->dahra->id);
});

it('counts an unknown code against the staff member', function (): void {
    $wrong = $this->code === '1111' ? '2222' : '1111';

    expect(fn () => TransferOrderForHandover::run($this->seller, $this->gurji, $wrong))
        ->toThrow(FulfilmentRefusal::class, 'code_invalid');
});

it('names the order of another branch\'s code, transfers it over HTTP and previews it here', function (): void {
    BranchStock::factory()->for($this->variant, 'variant')->for($this->gurji)->create(['quantity' => 3]);

    $this->actingAs($this->seller)->postJson(route('merchant.handover.preview'), ['code' => $this->code])
        ->assertStatus(409)
        ->assertJsonPath('reason', 'other_branch')
        ->assertJsonPath('details.branch', 'فرع الظهرة')
        ->assertJsonPath('details.reference', $this->order->reference)
        ->assertJsonPath('details.product', 'سامسونج Galaxy A55');

    $this->postJson(route('merchant.handover.transfer'), ['code' => $this->code])
        ->assertOk()
        ->assertJsonPath('order.public_id', $this->order->public_id)
        ->assertJsonPath('order.branch.name', $this->gurji->name);

    $this->postJson(route('merchant.handover.store'), ['code' => $this->code])
        ->assertOk()
        ->assertJsonPath('order.first_transfer_on', fn (?string $date): bool => $date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1);
    expect($this->order->refresh()->status)->toBeInstanceOf(Delivered::class);
});

it('starts the staff member\'s wrong-entry count over after a handover (QA 37)', function (): void {
    BranchStock::factory()->for($this->variant, 'variant')->for($this->gurji)->create(['quantity' => 5]);
    $gurjiManager = staffMember(MerchantRole::BranchManager, branch: $this->gurji);
    $order = Fulfilment::readyOrder($gurjiManager, $this->gurji, fulfilment: FulfilmentMethod::Pickup);
    $code = Fulfilment::code($order);
    $wrong = fn (string $right): string => $right === '1111' ? '2222' : '1111';

    $this->actingAs($this->seller)->postJson(route('merchant.handover.preview'), ['code' => $wrong($code)])->assertStatus(409);
    $this->postJson(route('merchant.handover.store'), ['code' => $code])->assertOk();

    $next = Fulfilment::readyOrder($gurjiManager, $this->gurji, fulfilment: FulfilmentMethod::Pickup);
    $nextCode = Fulfilment::code($next);
    $this->postJson(route('merchant.handover.preview'), ['code' => $wrong($nextCode)])
        ->assertJsonPath('details.attempts', 2);
    $this->postJson(route('merchant.handover.preview'), ['code' => $wrong($nextCode)])
        ->assertJsonPath('reason', 'code_invalid')
        ->assertJsonPath('details.attempts', 1);
});

it('issues codes of the configured length and shares it with merchant pages (M08)', function (): void {
    OperationsSettings::fake(['pickup_code_length' => 6]);
    $order = Fulfilment::readyOrder($this->dahraManager, $this->dahra, fulfilment: FulfilmentMethod::Pickup);

    expect(Fulfilment::code($order))->toMatch('/^\d{6}$/');

    $this->actingAs($this->dahraManager)->get(route('merchant.dashboard'))
        ->assertInertia(fn ($page) => $page->where('shell.pickup_code_length', 6));
});

it('refuses staff who may not hand over at the branch', function (): void {
    $this->actingAs(staffMember(MerchantRole::Seller, branch: Orders::branch()))
        ->postJson(route('merchant.handover.transfer'), ['code' => $this->code])
        ->assertStatus(409);
});
