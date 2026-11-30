<?php

declare(strict_types=1);

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\RejectOrder;
use App\Actions\Orders\RetryBankPlanPinning;
use App\Contracts\Orders\BankPlanPinning;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderRejectionReason;
use App\Exceptions\Orders\BankUnreachable;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Order;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use App\States\Orders\OrderStatus\Rejected;
use App\Support\Orders\BankPinningRetry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Orders;

/**
 * MW-3.4 «تعذّر القبول»: «نعيد المحاولة تلقائياً» — the five-minute retry of the bank's plan pinning.
 */
beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->bank = new class implements BankPlanPinning
    {
        public bool $answers = false;

        public int $calls = 0;

        public function pin(Order $order): void
        {
            $this->calls++;

            if (! $this->answers) {
                throw new BankUnreachable;
            }
        }
    };
    app()->instance(BankPlanPinning::class, $this->bank);
    $this->freezeSecond();
    $this->order = Orders::place(Orders::customer(), $this->branch, Orders::phone($this->branch));
    expect(fn () => AcceptOrder::run($this->owner, $this->order))->toThrow(OrderRefusal::class, 'order_on_hold');
});

it('leaves the order on hold while the bank still does not answer', function (): void {
    expect(RetryBankPlanPinning::run())->toBe(0)
        ->and($this->order->refresh()->status)->toBeInstanceOf(OnHold::class)
        ->and($this->order->deadline_paused_at)->not->toBeNull();
});

it('takes the order off hold once the bank answers, with the deadline moved by the pause, exactly once', function (): void {
    $this->travel(10)->minutes();
    $this->bank->answers = true;

    expect(RetryBankPlanPinning::run())->toBe(1);
    $order = $this->order->refresh();
    expect($order->status)->toBeInstanceOf(NewOrder::class)
        ->and($order->hold_reason)->toBeNull()
        ->and($order->respond_by->equalTo(now()->addHours(24)))->toBeTrue()
        ->and(RetryBankPlanPinning::run())->toBe(0);
});

it('leaves alone an order someone answered meanwhile', function (): void {
    RejectOrder::run($this->owner, $this->order, OrderRejectionReason::OutOfStock);
    $this->bank->answers = true;

    expect(RetryBankPlanPinning::run())->toBe(0)
        ->and($this->order->refresh()->status)->toBeInstanceOf(Rejected::class)
        ->and($this->bank->calls)->toBe(1);
});

it('runs every five minutes and tells when the next retry is', function (): void {
    $this->travelTo(now()->setTime(10, 7, 30));

    expect(BankPinningRetry::nextRunAt()->format('H:i'))->toBe('10:10');

    $event = collect(app(Schedule::class)->events())->first(fn ($event): bool => str_contains((string) $event->command, 'orders:retry-bank-pinning'));
    expect($event?->expression)->toBe('*/5 * * * *');
});
