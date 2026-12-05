<?php

declare(strict_types=1);

use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\PreviewHandover;
use App\Actions\Fulfilment\RevealPickupCode;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\FulfilmentMethod;
use App\Settings\OperationsSettings;
use App\States\Orders\OrderStatus\Delivered;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

/**
 * The operations setting `pickup_code_length` (default 4, 4 to 8; ADR 0006 «Operations settings»):
 * it sets the digits of new codes and the window's slots, and codes already issued keep working.
 */
beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
});

it('issues 4-digit codes by default and shares the length with merchant pages', function (): void {
    $order = Fulfilment::readyOrder($this->manager, $this->branch, fulfilment: FulfilmentMethod::Pickup);

    expect(app(OperationsSettings::class)->pickup_code_length)->toBe(4)
        ->and(Fulfilment::code($order))->toMatch('/^\d{4}$/');

    $this->actingAs($this->manager)->get(route('merchant.dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('shell.pickup_code_length', 4));
});

it('keeps codes issued before the length changed working, while new codes use the new length', function (int $from, int $to): void {
    OperationsSettings::fake(['pickup_code_length' => $from]);
    $earlier = Fulfilment::readyOrder($this->manager, $this->branch, fulfilment: FulfilmentMethod::Pickup);
    $earlierCode = Fulfilment::code($earlier);

    OperationsSettings::fake(['pickup_code_length' => $to]);
    $later = Fulfilment::readyOrder($this->manager, $this->branch, fulfilment: FulfilmentMethod::Pickup);

    expect(strlen($earlierCode))->toBe($from)
        ->and(Fulfilment::code($earlier))->toBe($earlierCode)
        ->and(Fulfilment::code($later))->toMatch('/^\d{'.$to.'}$/')
        ->and(PreviewHandover::run($this->manager, $this->branch, $earlierCode)['public_id'])->toBe($earlier->public_id)
        ->and(HandOverOrder::run($this->manager, $this->branch, $earlierCode)->status)->toBeInstanceOf(Delivered::class);

    $refreshed = RevealPickupCode::run($later->customer, $later, refresh: true)->code;
    expect($refreshed)->toMatch('/^\d{'.$to.'}$/');
})->with([
    'longer' => [4, 6],
    'shorter' => [8, 4],
]);
