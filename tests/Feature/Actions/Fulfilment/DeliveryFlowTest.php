<?php

declare(strict_types=1);

use App\Actions\Fulfilment\AssignDriver;
use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\ReportDeliveryFailed;
use App\Actions\Fulfilment\ResendDriverText;
use App\Actions\Fulfilment\ReturnDeliveryToBranch;
use App\Actions\Fulfilment\SendOrderWithDriver;
use App\Actions\Fulfilment\SuspendDriver;
use App\Enums\Fulfilment\DeliveryFailureReason;
use App\Enums\Fulfilment\DeliverySmsStatus;
use App\Enums\Fulfilment\FulfilmentNotice;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderEventType;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Branch;
use App\Models\Driver;
use App\Notifications\Fulfilment\FulfilmentNotification;
use App\States\Fulfilment\DeliveryStatus\Assigned;
use App\States\Fulfilment\DeliveryStatus\AwaitingDriver;
use App\States\Fulfilment\DeliveryStatus\Delivered as DeliveryDelivered;
use App\States\Fulfilment\DeliveryStatus\Failed;
use App\States\Fulfilment\DeliveryStatus\Returned;
use App\States\Orders\OrderStatus\Delivered;
use App\States\Orders\OrderStatus\DeliveryFailed;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\WithDriver;
use App\Support\Sms\SmsGateway;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Propaganistas\LaravelPhone\PhoneNumber;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

beforeEach(function (): void {
    // Deadlines are asserted to the second (24-hour choice, 3-day pickup), so the clock must not tick mid-test.
    $this->freezeSecond();
    Notification::fake();
    $this->branch = Orders::branch();
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->order = Fulfilment::readyOrder($this->manager, $this->branch);
    $this->driver = Fulfilment::driver($this->branch);
});

it('assigns a driver and texts them the order, address and customer phone (MW-4.1, GS6-02)', function (): void {
    $attempt = AssignDriver::run($this->seller, $this->order, $this->driver);
    $text = (string) sms()->lastMessageTo($this->driver->phone->formatE164());

    expect($attempt->status)->toBeInstanceOf(Assigned::class)
        ->and($attempt->attempt_no)->toBe(1)
        ->and($attempt->sms_status)->toBe(DeliverySmsStatus::Sent)
        ->and($text)->toContain($this->order->reference)->toContain(Fulfilment::ADDRESS)->toContain('سامسونج Galaxy A55')
        ->and($text)->toContain($this->order->customer->phone->formatNational())
        ->and($this->order->refresh()->status)->toBeInstanceOf(Ready::class)
        ->and($this->order->events()->where('type', OrderEventType::DriverAssigned)->count())->toBe(1);
});

it('keeps the assignment when the text fails, marks it and tells the branch; resending works (MW-4.1)', function (): void {
    app()->instance(SmsGateway::class, new class implements SmsGateway
    {
        public function send(PhoneNumber $to, string $message): void
        {
            throw new RuntimeException('SMS provider down');
        }
    });

    $attempt = AssignDriver::run($this->manager, $this->order, $this->driver);
    expect($attempt->status)->toBeInstanceOf(Assigned::class)->and($attempt->refresh()->sms_status)->toBe(DeliverySmsStatus::Failed);
    Notification::assertSentTo($this->manager, FulfilmentNotification::class, fn (FulfilmentNotification $n): bool => $n->notice === FulfilmentNotice::DriverSmsFailed);

    app()->forgetInstance(SmsGateway::class);
    expect(ResendDriverText::run($this->manager, $attempt)->sms_status)->toBe(DeliverySmsStatus::Sent);
});

it('reassigns an attempt not yet out, and refuses suspended drivers, another branch\'s drivers and pickup orders', function (): void {
    AssignDriver::run($this->manager, $this->order, $this->driver);
    $other = Fulfilment::driver($this->branch, 'علي بن عمران');

    expect(AssignDriver::run($this->manager, $this->order, $other)->driver_id)->toBe($other->id)
        ->and(fn () => AssignDriver::run($this->manager, $this->order, Driver::factory()->suspended()->for($this->branch)->create(['merchant_id' => $this->branch->merchant_id])))
        ->toThrow(FulfilmentRefusal::class, 'driver_not_assignable')
        ->and(fn () => AssignDriver::run($this->manager, $this->order, Fulfilment::driver(Branch::factory()->for($this->branch->merchant)->create())))
        ->toThrow(FulfilmentRefusal::class, 'driver_not_assignable');

    $pickup = Fulfilment::readyOrder($this->manager, $this->branch, fulfilment: FulfilmentMethod::Pickup);
    expect(fn () => AssignDriver::run($this->manager, $pickup, $this->driver))->toThrow(FulfilmentRefusal::class, 'not_delivery_order');
});

it('sends the order out with the driver, who relays the customer\'s code: delivered (GS6-02)', function (): void {
    $attempt = Fulfilment::outWithDriver($this->manager, $this->order, $this->driver);

    expect($this->order->refresh()->status)->toBeInstanceOf(WithDriver::class)
        ->and(sms()->lastMessageTo($this->order->customer->phone->formatE164()))->toContain('خرج مع سائق')
        ->and(fn () => SendOrderWithDriver::run($this->manager, $attempt))->toThrow(FulfilmentRefusal::class, 'transition_not_allowed')
        ->and(fn () => AssignDriver::run($this->manager, $this->order, $this->driver))->toThrow(FulfilmentRefusal::class, 'transition_not_allowed');

    $delivered = HandOverOrder::run($this->seller, $this->branch, Fulfilment::code($this->order), $this->order);

    expect($delivered->status)->toBeInstanceOf(Delivered::class)
        ->and($attempt->refresh()->status)->toBeInstanceOf(DeliveryDelivered::class)
        ->and($attempt->delivered_at)->not->toBeNull();
});

it('records a failed delivery with its reason, texts the customer and gives 24 hours to choose (GS6-04)', function (): void {
    $attempt = Fulfilment::outWithDriver($this->manager, $this->order, $this->driver);

    $failed = ReportDeliveryFailed::run($this->seller, $attempt, DeliveryFailureReason::CustomerUnreachable);

    expect($failed->status)->toBeInstanceOf(Failed::class)
        ->and($failed->failure_reason)->toBe(DeliveryFailureReason::CustomerUnreachable)
        ->and($failed->customer_choice_by?->toIso8601String())->toBe(now()->addHours(24)->toIso8601String())
        ->and($this->order->refresh()->status)->toBeInstanceOf(DeliveryFailed::class)
        ->and(sms()->lastMessageTo($this->order->customer->phone->formatE164()))->toContain('الزبون لا يرد')
        ->and(fn () => ReportDeliveryFailed::run($this->seller, $failed, DeliveryFailureReason::WrongAddress))->toThrow(FulfilmentRefusal::class, 'transition_not_allowed');
});

it('needs a note for "other", and refuses a failure before the driver left', function (): void {
    $attempt = AssignDriver::run($this->manager, $this->order, $this->driver);

    expect(fn () => ReportDeliveryFailed::run($this->manager, $attempt, DeliveryFailureReason::Other, '  '))->toThrow(FulfilmentRefusal::class, 'note_required')
        ->and(fn () => ReportDeliveryFailed::run($this->manager, $attempt, DeliveryFailureReason::Other, 'المحل مغلق'))->toThrow(FulfilmentRefusal::class, 'transition_not_allowed');
});

it('turns a waiting delivery into a branch pickup when there is no driver (MW-4.1)', function (): void {
    $returned = ReturnDeliveryToBranch::run($this->manager, $this->order);

    expect($returned->status)->toBeInstanceOf(Returned::class)
        ->and($returned->pickup_by?->toIso8601String())->toBe(now()->addDays(3)->toIso8601String())
        ->and($this->order->refresh()->status)->toBeInstanceOf(Ready::class)
        ->and(sms()->lastMessageTo($this->order->customer->phone->formatE164()))->toContain('3 أيام')
        ->and(fn () => AssignDriver::run($this->manager, $this->order, $this->driver))->toThrow(FulfilmentRefusal::class, 'transition_not_allowed')
        ->and(HandOverOrder::run($this->seller, $this->branch, Fulfilment::code($this->order))->status)->toBeInstanceOf(Delivered::class);
});

it('hands a failed delivery over at the branch when the customer walks in', function (): void {
    ReportDeliveryFailed::run($this->manager, Fulfilment::outWithDriver($this->manager, $this->order, $this->driver), DeliveryFailureReason::CustomerAbsent);

    expect(HandOverOrder::run($this->seller, $this->branch, Fulfilment::code($this->order))->status)->toBeInstanceOf(Delivered::class)
        ->and($this->order->deliveries()->sole()->status)->toBeInstanceOf(Returned::class);
});

it('sends a suspended driver\'s assigned orders back to waiting, but leaves an order already out with them', function (): void {
    $waiting = AssignDriver::run($this->manager, $this->order, $this->driver);
    $outOrder = Fulfilment::readyOrder($this->manager, $this->branch);
    $out = Fulfilment::outWithDriver($this->manager, $outOrder, $this->driver);

    SuspendDriver::run($this->manager, $this->driver);

    expect($waiting->refresh()->status)->toBeInstanceOf(AwaitingDriver::class)
        ->and($waiting->driver_id)->toBeNull()
        ->and($out->refresh()->status)->toBeInstanceOf(App\States\Fulfilment\DeliveryStatus\WithDriver::class)
        ->and($this->order->events()->where('type', OrderEventType::DriverUnassigned)->count())->toBe(1)
        ->and(fn () => AssignDriver::run($this->manager, $this->order, $this->driver->refresh()))->toThrow(FulfilmentRefusal::class, 'driver_not_assignable');
});

it('refuses fulfilment steps on orders that are not ready and to staff of other branches', function (): void {
    $cart = Orders::cart([[Orders::headphones($this->branch), $this->branch]], fulfilment: FulfilmentMethod::Delivery, address: Fulfilment::ADDRESS);
    $placed = Orders::checkout(Orders::customer(), $cart)->orders()->sole();
    $otherManager = staffMember(MerchantRole::BranchManager, branch: Branch::factory()->for($this->branch->merchant)->create());

    expect(fn () => AssignDriver::run($this->manager, $placed, $this->driver))->toThrow(FulfilmentRefusal::class, 'transition_not_allowed')
        ->and(fn () => ReturnDeliveryToBranch::run($this->manager, $placed))->toThrow(FulfilmentRefusal::class, 'transition_not_allowed')
        ->and($placed->deliveries()->count())->toBe(0)
        ->and(fn () => AssignDriver::run($otherManager, $this->order, $this->driver))
        ->toThrow(fn (AuthorizationException $e) => expect($e->status())->toBe(404));
});
