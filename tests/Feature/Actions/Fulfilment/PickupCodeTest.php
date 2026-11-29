<?php

declare(strict_types=1);

use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\PreviewHandover;
use App\Actions\Fulfilment\RevealPickupCode;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderEventType;
use App\Events\Orders\OrderDelivered;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\AuditEntry;
use App\Models\Branch;
use App\Models\JournalEntry;
use App\Models\PickupCode;
use App\States\Orders\OrderStatus\Delivered;
use App\States\Orders\OrderStatus\Ready;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->order = Fulfilment::readyOrder($this->manager, $this->branch, fulfilment: FulfilmentMethod::Pickup);
});

/**
 * A code for the order that is not its real one.
 */
function wrongPickupCode(string $right): string
{
    return $right === '0000' ? '1111' : '0000';
}

it('reveals a 4-digit code once the order is ready, the same on every reveal, and refreshes it on request (R7.4)', function (): void {
    $customer = $this->order->customer;
    $first = RevealPickupCode::run($customer, $this->order);

    expect($first->code)->toMatch('/^\d{4}$/')
        ->and(RevealPickupCode::run($customer, $this->order)->code)->toBe($first->code)
        ->and(PickupCode::query()->sole()->code_hash)->not->toContain($first->code)
        ->and(PickupCode::query()->sole()->toArray())->not->toHaveKeys(['code', 'code_hash']);

    $refreshed = RevealPickupCode::run($customer, $this->order, refresh: true);
    expect(PickupCode::query()->count())->toBe(1)
        ->and(PickupCode::query()->sole()->matches($refreshed->code))->toBeTrue();
});

it('shows no code before the order is ready, nor to another customer', function (): void {
    $placed = Orders::place(Orders::customer(), $this->branch, Orders::headphones($this->branch));

    expect(fn () => RevealPickupCode::run($placed->customer, $placed))->toThrow(FulfilmentRefusal::class, 'not_handoverable')
        ->and(fn () => RevealPickupCode::run($placed->customer, $this->order))->toThrow(AuthorizationException::class);
});

it('previews the order on the right code, then hands it over: stock committed, delivery posted, plan started (GS6-01)', function (): void {
    Event::fake([OrderDelivered::class]);
    $code = Fulfilment::code($this->order);

    $preview = PreviewHandover::run($this->seller, $this->branch, $code);
    expect($preview['reference'])->toBe($this->order->reference)
        ->and($preview['items'][0]['name'])->toBe('سامسونج Galaxy A55')
        ->and($this->order->refresh()->status)->toBeInstanceOf(Ready::class);

    $delivered = HandOverOrder::run($this->seller, $this->branch, $code);

    expect($delivered->status)->toBeInstanceOf(Delivered::class)
        ->and(PickupCode::query()->sole()->used_at)->not->toBeNull()
        ->and(JournalEntry::query()->whereMorphedTo('source', $this->order)->where('event_type', LedgerEventType::Delivery)->count())->toBe(1)
        ->and(AuditEntry::query()->where('event', AuditEvent::OrderHandedOver->value)->count())->toBe(1)
        ->and(fn () => HandOverOrder::run($this->seller, $this->branch, $code))->toThrow(FulfilmentRefusal::class, 'code_invalid');
    Event::assertDispatchedTimes(OrderDelivered::class, 1);
});

it('counts wrong codes for the order, locks it for 15 minutes after the third, and then lets it try again (GS6-03)', function (): void {
    $code = Fulfilment::code($this->order);
    $wrong = wrongPickupCode($code);
    $enter = fn (string $entered) => HandOverOrder::run($this->manager, $this->branch, $entered, $this->order);

    expect(fn () => $enter($wrong))->toThrow(FulfilmentRefusal::class, 'code_invalid')
        ->and(fn () => $enter($wrong))->toThrow(FulfilmentRefusal::class, 'code_invalid')
        ->and(fn () => $enter($wrong))->toThrow(FulfilmentRefusal::class, 'code_locked')
        ->and(fn () => $enter($code))->toThrow(FulfilmentRefusal::class, 'code_locked')
        ->and($this->order->refresh()->status)->toBeInstanceOf(Ready::class)
        ->and($this->order->events()->where('type', OrderEventType::PickupCodeLocked)->count())->toBe(1)
        ->and(RevealPickupCode::run($this->order->customer, $this->order)->lockedUntil)->not->toBeNull();

    $this->travel(16)->minutes();

    expect($enter($code)->status)->toBeInstanceOf(Delivered::class);
});

it('tells how many attempts are left', function (): void {
    $code = Fulfilment::code($this->order);

    try {
        HandOverOrder::run($this->manager, $this->branch, wrongPickupCode($code), $this->order);
    } catch (FulfilmentRefusal $refusal) {
        expect($refusal->details['attempts'])->toBe(2)->and($refusal->userMessage())->toContain('2');
    }
});

it('refuses a code of another branch\'s order without counting it, naming that branch (GS6-03)', function (): void {
    $dahra = Branch::factory()->for($this->branch->merchant)->create(['name' => 'فرع الظهرة']);
    $owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $code = Fulfilment::code($this->order);

    expect(fn () => HandOverOrder::run($owner, $dahra, $code))->toThrow(FulfilmentRefusal::class, 'other_branch');

    try {
        PreviewHandover::run($owner, $dahra, $code);
    } catch (FulfilmentRefusal $refusal) {
        expect($refusal->userMessage())->toContain('فرع قرجي');
    }

    expect(PickupCode::query()->sole()->attempts)->toBe(0)
        ->and($this->order->refresh()->status)->toBeInstanceOf(Ready::class);
});

it('throttles unknown codes per staff member so the 10,000 codes cannot be swept', function (): void {
    Fulfilment::code($this->order);
    $unused = collect(range(0, 9999))->map(fn (int $n): string => str_pad((string) $n, 4, '0', STR_PAD_LEFT))
        ->first(fn (string $code): bool => ! PickupCode::query()->sole()->matches($code));

    expect(fn () => PreviewHandover::run($this->seller, $this->branch, $unused))->toThrow(FulfilmentRefusal::class, 'code_invalid')
        ->and(fn () => PreviewHandover::run($this->seller, $this->branch, 'abcd'))->toThrow(FulfilmentRefusal::class, 'code_invalid')
        ->and(fn () => PreviewHandover::run($this->seller, $this->branch, $unused))->toThrow(FulfilmentRefusal::class, 'code_locked')
        ->and(fn () => PreviewHandover::run($this->seller, $this->branch, Fulfilment::code($this->order)))->toThrow(FulfilmentRefusal::class, 'code_locked')
        ->and(PreviewHandover::run($this->manager, $this->branch, Fulfilment::code($this->order))['reference'])->toBe($this->order->reference);
});

it('refuses staff of another store, another branch, a bank, or without the handover permission', function (): void {
    $code = Fulfilment::code($this->order);
    $otherBranch = Branch::factory()->for($this->branch->merchant)->create();

    $notFound = fn (AuthorizationException $e) => expect($e->status())->toBe(404);

    expect(fn () => HandOverOrder::run(staffMember(MerchantRole::Owner), $this->branch, $code))->toThrow($notFound)
        ->and(fn () => HandOverOrder::run(staffMember(MerchantRole::Seller, branch: $otherBranch), $this->branch, $code))->toThrow($notFound)
        ->and(fn () => HandOverOrder::run(staffMember(BankRole::Manager), $this->branch, $code))->toThrow($notFound)
        ->and(fn () => HandOverOrder::run(staffMember(TayserRole::Operations), $this->branch, $code))->toThrow(AuthorizationException::class)
        ->and($this->order->refresh()->status)->toBeInstanceOf(Ready::class);
});
