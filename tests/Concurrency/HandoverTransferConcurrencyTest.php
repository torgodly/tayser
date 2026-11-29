<?php

declare(strict_types=1);

use App\Actions\Fulfilment\TransferOrderForHandover;
use App\Actions\Orders\TransferOrderToBranch;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\FulfilmentMethod;
use App\Models\BranchStock;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Concurrency;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

/**
 * M07 on PostgreSQL: a ready order moved to the branch where its code is entered locks both branches' stock rows in
 * one ascending-id pass (ADR 0006 Orders §6), so it never deadlocks against an opposite transfer, and two staff
 * entering one code at once move it once.
 */
beforeEach(function (): void {
    Notification::fake();
    $this->gurji = Orders::branch();
    $this->dahra = Orders::branch($this->gurji->merchant);
    $this->phone = Orders::phone($this->gurji, 10);
    BranchStock::factory()->for($this->phone, 'variant')->for($this->dahra)->create(['quantity' => 10]);
    $this->owner = staffMember(MerchantRole::Owner, $this->gurji->merchant);
    $this->gurjiSeller = staffMember(MerchantRole::Seller, branch: $this->gurji);
    $this->gurjiManager = staffMember(MerchantRole::BranchManager, branch: $this->gurji);
});

it('moves a ready order here while a new order moves the other way, without a deadlock', function (): void {
    $ready = Fulfilment::readyOrder(staffMember(MerchantRole::BranchManager, branch: $this->dahra), $this->dahra, fulfilment: FulfilmentMethod::Pickup);
    $code = Fulfilment::code($ready);
    $new = Orders::place(Orders::customer(), $this->gurji, $this->phone);

    $outcomes = Concurrency::race([
        fn () => TransferOrderForHandover::run($this->gurjiSeller, $this->gurji, $code),
        fn () => TransferOrderToBranch::run($this->owner, $new, $this->dahra),
    ]);

    expect($outcomes)->toBe([Concurrency::OK, Concurrency::OK])
        ->and($ready->refresh()->branch_id)->toBe($this->gurji->id)
        ->and($new->refresh()->branch_id)->toBe($this->dahra->id)
        ->and(Orders::stock($this->phone, $this->gurji)->reserved)->toBe(1)
        ->and(Orders::stock($this->phone, $this->dahra)->reserved)->toBe(1);
});

it('moves an order once when two staff enter its code at the same time', function (): void {
    $ready = Fulfilment::readyOrder(staffMember(MerchantRole::BranchManager, branch: $this->dahra), $this->dahra, fulfilment: FulfilmentMethod::Pickup);
    $code = Fulfilment::code($ready);

    $outcomes = Concurrency::race([
        fn () => TransferOrderForHandover::run($this->gurjiSeller, $this->gurji, $code),
        fn () => TransferOrderForHandover::run($this->gurjiManager, $this->gurji, $code),
    ]);

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and($outcomes)->toBe([Concurrency::OK, Concurrency::OK])
        ->and($ready->refresh()->branch_id)->toBe($this->gurji->id)
        ->and(Orders::stock($this->phone, $this->gurji)->reserved)->toBe(1)
        ->and(Orders::stock($this->phone, $this->dahra)->reserved)->toBe(0);
});
