<?php

declare(strict_types=1);

use App\Actions\Customers\SuspendCustomer;
use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\ChangeBranchAcceptanceMode;
use App\Actions\Orders\HoldOrdersOfSuspendedCustomer;
use App\Actions\Orders\RejectOrder;
use App\Actions\Orders\ResumeHeldOrder;
use App\Actions\Orders\TransferOrderToBranch;
use App\Contracts\Orders\BankPlanPinning;
use App\Enums\Customers\CustomerSuspensionReason;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderRejectionReason;
use App\Enums\Organizations\BranchAcceptanceMode;
use App\Enums\Organizations\MerchantStatus;
use App\Exceptions\Orders\BankUnreachable;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\BranchStock;
use App\Models\JournalEntry;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Product;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->customer = Orders::customer();
});

it('puts the order on hold when the item went out of stock before acceptance, and can transfer it (MW-3.4)', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);
    Orders::stock($this->phone, $this->branch)->forceFill(['is_available' => false])->save();

    expect(fn () => AcceptOrder::run($this->owner, $order))->toThrow(OrderRefusal::class, 'order_on_hold');
    $held = $order->refresh();
    expect($held->status)->toBeInstanceOf(OnHold::class)
        ->and($held->hold_reason)->toBe(OrderHoldReason::OutOfStock)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('معلّق')
        ->and(fn () => ResumeHeldOrder::run($this->owner, $held))->toThrow(OrderRefusal::class, 'hold_not_cleared');

    $dahra = Orders::branch($this->branch->merchant);
    $variant = $this->phone;
    BranchStock::factory()->for($variant, 'variant')->for($dahra)->create(['quantity' => 3]);

    $moved = TransferOrderToBranch::run($this->owner, $held, $dahra);
    expect($moved->status)->toBeInstanceOf(NewOrder::class)
        ->and($moved->branch_id)->toBe($dahra->id)
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(0)
        ->and(Orders::stock($this->phone, $dahra)->reserved)->toBe(1)
        ->and(AcceptOrder::run($this->owner, $moved)->status)->toBeInstanceOf(Accepted::class);
});

it('refuses a transfer to another store\'s branch', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);

    expect(fn () => TransferOrderToBranch::run($this->owner, $order, Orders::branch()))->toThrow(OrderRefusal::class, 'branch_not_eligible')
        ->and(fn () => TransferOrderToBranch::run($this->owner, $order, $this->branch))->toThrow(OrderRefusal::class, 'branch_not_eligible');
});

it('holds when the customer\'s limit was lowered, showing the difference only, and resumes once it fits', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);
    $this->customer->forceFill(['available_amount' => 300_000])->save();

    expect(fn () => AcceptOrder::run($this->owner, $order))->toThrow(OrderRefusal::class, 'order_on_hold')
        ->and($order->refresh()->hold_reason)->toBe(OrderHoldReason::CapacityChanged)
        ->and(fn () => ResumeHeldOrder::run($this->owner, $order))->toThrow(OrderRefusal::class, 'hold_not_cleared');

    $this->customer->forceFill(['available_amount' => 792_000])->save();
    expect(ResumeHeldOrder::run($this->owner, $order)->status)->toBeInstanceOf(NewOrder::class);
});

it('pauses the deadline while the bank cannot pin the plan and resumes it with the time left', function (): void {
    $this->freezeSecond();
    $order = Orders::place($this->customer, $this->branch, $this->phone);
    app()->instance(BankPlanPinning::class, new class implements BankPlanPinning
    {
        public function pin(Order $order): void
        {
            throw new BankUnreachable;
        }
    });

    expect(fn () => AcceptOrder::run($this->owner, $order))->toThrow(OrderRefusal::class, 'order_on_hold');
    expect($order->refresh()->deadline_paused_at)->not->toBeNull()
        ->and($order->secondsToRespond(now()->addHours(30)))->toBe(24 * 3600);

    $this->travel(2)->hours();
    app()->forgetInstance(BankPlanPinning::class);
    $resumed = ResumeHeldOrder::run($this->owner, $order);

    expect($resumed->status)->toBeInstanceOf(NewOrder::class)
        ->and($resumed->respond_by->equalTo(now()->addHours(24)))->toBeTrue()
        ->and(AcceptOrder::run($this->owner, $resumed)->status)->toBeInstanceOf(Accepted::class);
});

it('holds the customer\'s open installment orders when the bank suspends them; the merchant may reject (GS5-06)', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);
    $accepted = AcceptOrder::run($this->owner, Orders::place($this->customer, $this->branch, Orders::headphones($this->branch)));
    $officer = staffMember(BankRole::Manager, $this->customer->bank);

    SuspendCustomer::run($officer, $this->customer, CustomerSuspensionReason::AccountHold);

    expect($order->refresh()->status)->toBeInstanceOf(OnHold::class)
        ->and($order->hold_reason)->toBe(OrderHoldReason::CustomerSuspended)
        ->and($accepted->refresh()->status)->toBeInstanceOf(OnHold::class)
        ->and($accepted->held_from)->toBe(Accepted::$name)
        ->and(fn () => ResumeHeldOrder::run($this->owner, $order))->toThrow(OrderRefusal::class, 'hold_not_cleared');

    RejectOrder::run($this->owner, $accepted, OrderRejectionReason::CannotFulfil);
    expect(JournalEntry::query()->where('event_type', 'reversal')->count())->toBe(1);
});

it('skips an order that moved on between the selection and its lock, and counts only the orders held (L1)', function (): void {
    $moved = AcceptOrder::run($this->owner, Orders::place($this->customer, $this->branch, $this->phone));
    $this->travel(1)->minutes();
    $waiting = Orders::place($this->customer, $this->branch, Orders::headphones($this->branch));
    $handedOver = false;
    Order::retrieved(function (Order $order) use ($moved, &$handedOver): void {
        if (! $handedOver && $order->id === $moved->id) {
            $handedOver = true;
            Order::query()->whereKey($moved->id)->update(['status' => 'with_driver']);
        }
    });

    expect(HoldOrdersOfSuspendedCustomer::run($this->customer))->toBe(1)
        ->and($moved->refresh()->status->getValue())->toBe('with_driver')
        ->and($waiting->refresh()->status)->toBeInstanceOf(OnHold::class);
});

it('holds an order whose product or store is no longer on sale at acceptance, and keeps it held until it is again (L7)', function (Closure $stopSelling, Closure $resell, OrderHoldReason $reason = OrderHoldReason::NotOnSale): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);
    $stopSelling($this->phone->product, $this->branch->merchant);

    expect(fn () => AcceptOrder::run($this->owner, $order))->toThrow(OrderRefusal::class, 'order_on_hold')
        ->and($order->refresh()->hold_reason)->toBe($reason)
        ->and(fn () => ResumeHeldOrder::run($this->owner, $order))->toThrow(OrderRefusal::class, 'hold_not_cleared');

    $resell($this->phone->product, $this->branch->merchant);
    expect(ResumeHeldOrder::run($this->owner, $order)->status)->toBeInstanceOf(NewOrder::class);
})->with([
    'product archived' => [
        fn (Product $product) => Product::query()->whereKey($product->id)->update(['status' => 'archived']),
        fn (Product $product) => Product::query()->whereKey($product->id)->update(['status' => 'published']),
    ],
    'product hidden by Tayser' => [
        fn (Product $product) => Product::query()->whereKey($product->id)->update(['hidden_by_tayser_at' => now()]),
        fn (Product $product) => Product::query()->whereKey($product->id)->update(['hidden_by_tayser_at' => null]),
    ],
    'store suspended' => [
        fn (Product $product, Merchant $merchant) => $merchant->forceFill(['status' => MerchantStatus::Suspended])->save(),
        fn (Product $product, Merchant $merchant) => $merchant->forceFill(['status' => MerchantStatus::Active])->save(),
        OrderHoldReason::StoreSuspended, // Tayser suspended the store (onboarding)
    ],
    'installment selling suspended' => [
        fn (Product $product, Merchant $merchant) => $merchant->forceFill(['installment_selling_suspended_at' => now()])->save(),
        fn (Product $product, Merchant $merchant) => $merchant->forceFill(['installment_selling_suspended_at' => null])->save(),
        OrderHoldReason::InstallmentSellingSuspended, // unpaid Tayser share (billing)
    ],
]);

it('accepts automatically at a branch on automatic acceptance, from the next order on (GS5-07)', function (): void {
    $waiting = Orders::place($this->customer, $this->branch, $this->phone);
    ChangeBranchAcceptanceMode::run($this->owner, $this->branch, BranchAcceptanceMode::Auto);
    $this->travel(1)->minutes();

    $auto = Orders::place($this->customer, $this->branch->refresh(), Orders::headphones($this->branch));

    expect($waiting->refresh()->status)->toBeInstanceOf(NewOrder::class)
        ->and($auto->refresh()->status)->toBeInstanceOf(Accepted::class)
        ->and($auto->auto_accepted)->toBeTrue()
        ->and($auto->accepted_by_id)->toBeNull();
});

it('holds an automatic order when something blocks it, and only staff who answer orders change the mode', function (): void {
    $this->branch->forceFill(['acceptance_mode' => BranchAcceptanceMode::Auto])->save();
    app()->instance(BankPlanPinning::class, new class implements BankPlanPinning
    {
        public function pin(Order $order): void
        {
            throw new BankUnreachable;
        }
    });

    $order = Orders::place($this->customer, $this->branch, $this->phone);
    expect($order->refresh()->status)->toBeInstanceOf(OnHold::class);

    $seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    expect(fn () => ChangeBranchAcceptanceMode::run($seller, $this->branch, BranchAcceptanceMode::Manual))
        ->toThrow(AuthorizationException::class);
});
