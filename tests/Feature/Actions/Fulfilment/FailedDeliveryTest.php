<?php

declare(strict_types=1);

use App\Actions\Fulfilment\ChooseDeliveryAlternative;
use App\Actions\Fulfilment\FlagLapsedBranchPickups;
use App\Actions\Fulfilment\ReportDeliveryFailed;
use App\Actions\Fulfilment\RescheduleDelivery;
use App\Actions\Fulfilment\RescheduleUnansweredFailedDeliveries;
use App\Enums\Fulfilment\DeliveryAlternative;
use App\Enums\Fulfilment\DeliveryFailureReason;
use App\Enums\Fulfilment\FulfilmentNotice;
use App\Enums\Identity\MerchantRole;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Delivery;
use App\Notifications\Fulfilment\FulfilmentNotification;
use App\States\Fulfilment\DeliveryStatus\AwaitingDriver;
use App\States\Fulfilment\DeliveryStatus\Failed;
use App\States\Fulfilment\DeliveryStatus\Rescheduled;
use App\States\Fulfilment\DeliveryStatus\Returned;
use App\States\Orders\OrderStatus\DeliveryFailed;
use App\States\Orders\OrderStatus\Ready;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

beforeEach(function (): void {
    // Deadlines are asserted to the second (24-hour choice, 3-day pickup), so the clock must not tick mid-test.
    $this->freezeSecond();
    Notification::fake();
    $this->branch = Orders::branch();
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->order = Fulfilment::readyOrder($this->manager, $this->branch);
    $this->driver = Fulfilment::driver($this->branch);
    $this->failed = ReportDeliveryFailed::run($this->manager, Fulfilment::outWithDriver($this->manager, $this->order, $this->driver), DeliveryFailureReason::CustomerAbsent);
});

it('reschedules at a slot the store sets: a second attempt waits for a driver and the order is ready (MW-4.2)', function (): void {
    $slot = now()->addDay()->setTime(10, 0);
    $next = RescheduleDelivery::run($this->manager, $this->failed, $slot);

    expect($next->attempt_no)->toBe(2)
        ->and($next->status)->toBeInstanceOf(AwaitingDriver::class)
        ->and($next->scheduled_for?->equalTo($slot))->toBeTrue()
        ->and($this->failed->refresh()->status)->toBeInstanceOf(Rescheduled::class)
        ->and($this->order->refresh()->status)->toBeInstanceOf(Ready::class)
        ->and(fn () => RescheduleDelivery::run($this->manager, $this->failed))->toThrow(FulfilmentRefusal::class, 'transition_not_allowed');
});

it('refuses a slot in the past or more than 7 days ahead', function (): void {
    expect(fn () => RescheduleDelivery::run($this->manager, $this->failed, now()->subHour()))->toThrow(FulfilmentRefusal::class, 'slot_invalid')
        ->and(fn () => RescheduleDelivery::run($this->manager, $this->failed, now()->addDays(8)))->toThrow(FulfilmentRefusal::class, 'slot_invalid');
});

it('returns the order to the branch for 3 days after the second failure (MW-4.2 «تعذّر التوصيل مرتين»)', function (): void {
    RescheduleDelivery::run($this->manager, $this->failed);
    $second = Fulfilment::outWithDriver($this->manager, $this->order->refresh(), $this->driver);

    $returned = ReportDeliveryFailed::run($this->manager, $second, DeliveryFailureReason::CustomerUnreachable);

    expect($returned->attempt_no)->toBe(2)
        ->and($returned->status)->toBeInstanceOf(Returned::class)
        ->and($returned->customer_choice_by)->toBeNull()
        ->and($returned->pickup_by?->toIso8601String())->toBe(now()->addDays(3)->toIso8601String())
        ->and($this->order->refresh()->status)->toBeInstanceOf(Ready::class)
        ->and(Delivery::query()->whereBelongsTo($this->order)->count())->toBe(2)
        ->and(sms()->lastMessageTo($this->order->customer->phone->formatE164()))->toContain('3 أيام');
});

it('lets the customer choose a second attempt or branch pickup within 24 hours, and tells the branch', function (DeliveryAlternative $choice, string $state): void {
    $result = ChooseDeliveryAlternative::run($this->order->customer, $this->order, $choice);

    expect($result->status)->toBeInstanceOf($state)
        ->and($this->order->refresh()->status)->toBeInstanceOf(Ready::class);
    Notification::assertSentTo($this->manager, FulfilmentNotification::class, fn (FulfilmentNotification $n): bool => $n->notice === FulfilmentNotice::CustomerChoseAlternative);
})->with([
    'second attempt' => [DeliveryAlternative::SecondAttempt, AwaitingDriver::class],
    'branch pickup' => [DeliveryAlternative::BranchPickup, Returned::class],
]);

it('closes the customer\'s choice after 24 hours, and refuses another customer', function (): void {
    expect(fn () => ChooseDeliveryAlternative::run(Orders::customer(), $this->order, DeliveryAlternative::BranchPickup))->toThrow(AuthorizationException::class);

    $this->travel(25)->hours();

    expect(fn () => ChooseDeliveryAlternative::run($this->order->customer, $this->order, DeliveryAlternative::BranchPickup))->toThrow(FulfilmentRefusal::class, 'choice_window_closed')
        ->and($this->order->refresh()->status)->toBeInstanceOf(DeliveryFailed::class);
});

it('reschedules unanswered failures after 24 hours, once (fulfilment:reschedule-unanswered)', function (): void {
    expect(RescheduleUnansweredFailedDeliveries::run())->toBe(0);

    $this->travel(24 * 60 + 1)->minutes();

    expect(RescheduleUnansweredFailedDeliveries::run())->toBe(1)
        ->and(RescheduleUnansweredFailedDeliveries::run())->toBe(0)
        ->and($this->failed->refresh()->status)->toBeInstanceOf(Rescheduled::class)
        ->and($this->order->refresh()->status)->toBeInstanceOf(Ready::class)
        ->and($this->order->deliveries()->where('attempt_no', 2)->sole()->status)->toBeInstanceOf(AwaitingDriver::class);
    Notification::assertSentTo($this->manager, FulfilmentNotification::class, fn (FulfilmentNotification $n): bool => $n->notice === FulfilmentNotice::ChoiceLapsed);
});

it('flags an order not collected within 3 days of returning, once (fulfilment:flag-lapsed-pickups)', function (): void {
    ChooseDeliveryAlternative::run($this->order->customer, $this->order, DeliveryAlternative::BranchPickup);

    $this->travel(2)->days();
    expect(FlagLapsedBranchPickups::run())->toBe(0);

    $this->travel(24 * 60 + 1)->minutes();
    expect(FlagLapsedBranchPickups::run())->toBe(1)
        ->and(FlagLapsedBranchPickups::run())->toBe(0)
        ->and($this->failed->refresh()->pickup_lapsed_at)->not->toBeNull()
        ->and($this->failed->status)->toBeInstanceOf(Returned::class);
    Notification::assertSentTo($this->manager, FulfilmentNotification::class, fn (FulfilmentNotification $n): bool => $n->notice === FulfilmentNotice::PickupWindowLapsed);
});

it('keeps the failed attempt failed while the customer decides', function (): void {
    expect($this->failed->status)->toBeInstanceOf(Failed::class)
        ->and($this->order->refresh()->status)->toBeInstanceOf(DeliveryFailed::class);
});
