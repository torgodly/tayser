<?php

declare(strict_types=1);

use App\Actions\Orders\ConfirmCheckout;
use App\Actions\Orders\StartCheckout;
use App\Contracts\Customers\CustomerCapacity;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\CheckoutStatus;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderItemStatus;
use App\Enums\Orders\OrderNotice;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Orders\OrderSource;
use App\Enums\Plans\PlanDuration;
use App\Exceptions\Identity\OtpInvalid;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\CapacityHold;
use App\Models\Customer;
use App\Models\Merchant;
use App\Notifications\Orders\OrderNotification;
use App\States\Orders\OrderStatus\NewOrder;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Support\Orders;

beforeEach(fn () => Notification::fake());

it('places one order per store with the price, rate and schedule snapshot and holds stock and capacity (GS3-01, GS3-03)', function (): void {
    $this->freezeSecond();
    $riyada = Orders::branch();
    $other = Orders::branch(Merchant::factory()->create(['rate_bps' => 1500]));
    $phone = Orders::phone($riyada);
    $headphones = Orders::headphones($other);
    $owner = staffMember(MerchantRole::Owner, $riyada->merchant);
    $customer = Orders::customer();

    $checkout = Orders::checkout($customer, Orders::cart([[$phone, $riyada], [$headphones, $other]]));

    expect($checkout->status)->toBe(CheckoutStatus::Placed)
        ->and($checkout->orders()->count())->toBe(2);

    $order = $checkout->orders()->whereBelongsTo($riyada->merchant)->sole();
    $item = $order->items()->sole();

    expect($order->status)->toBeInstanceOf(NewOrder::class)
        ->and($order->reference)->toStartWith('TS-')
        ->and($order->source)->toBe(OrderSource::App)
        ->and($order->total_amount)->toBe(4_500_000)
        ->and($order->monthly_amount)->toBe(375_000)
        ->and($order->schedule)->toBe(array_fill(0, 12, 375_000))
        ->and($order->rate_bps)->toBe(2000)
        ->and($order->merchant_total_amount)->toBe(3_750_000)
        ->and($order->respond_by->equalTo(now()->addHours(24)))->toBeTrue()
        ->and($item->merchant_installment_unit_amount)->toBe(3_750_000)
        ->and($item->customer_installment_unit_amount)->toBe(4_500_000)
        ->and($item->customer_cash_unit_amount)->toBe(3_960_000)
        ->and($item->status)->toBe(OrderItemStatus::Pending)
        ->and(Orders::stock($phone, $riyada)->reserved)->toBe(1)
        ->and(CapacityHold::query()->whereMorphedTo('holder', $item)->value('monthly_amount'))->toBe(375_000)
        ->and($order->events()->count())->toBe(1);

    // 375.00 and 368.00 / 12 = 30.67 (at 15%) held: 792.00 − 405.67 left.
    expect(app(CustomerCapacity::class)->available($customer)->dirham())->toBe(386_330);
    Notification::assertSentTo($owner, OrderNotification::class, fn (OrderNotification $notification): bool => $notification->notice === OrderNotice::NewOrder);
});

it('accepts the rules example of 375.00 + 30.00 within 412.00 available (ADR 0002)', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $earbuds = Orders::product($branch, 'سماعات', 300_000, 280_000, 5);
    $customer = Orders::customer(existingDeductionsAmount: 380_000);

    $checkout = Orders::checkout($customer, Orders::cart([[$phone, $branch], [$earbuds, $branch]]));

    expect($checkout->orders()->sole()->monthly_amount)->toBe(405_000);
});

it('refuses an over-limit cart with the difference and suggestions only (GS3-02)', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $customer = Orders::customer(salaryAmount: 1_000_000);

    try {
        StartCheckout::run($customer, Orders::cart([[$phone, $branch]], plans: [$branch->merchant_id => PlanDuration::SixMonths]));
        $this->fail('Expected over_limit.');
    } catch (OrderRefusal $refusal) {
        expect($refusal->reason)->toBe(OrderRefusalReason::OverLimit)
            ->and($refusal->details['difference_amount'])->toBe(750_000 - 330_000)
            ->and($refusal->details['suggestions'])->toBe(['fewer_items', 'limit_increase'])
            ->and($refusal->details)->not->toHaveKey('available_amount');
    }

    expect(sms()->sent())->toBe([]);
});

it('suggests a longer plan when the longest one fits', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $customer = Orders::customer(salaryAmount: 1_200_000); // 396.00 a month

    $refusal = rescue(fn () => StartCheckout::run($customer, Orders::cart([[$phone, $branch]], plans: [$branch->merchant_id => PlanDuration::SixMonths])), fn (OrderRefusal $refusal) => $refusal, false);

    expect($refusal->details['suggestions'])->toContain('longer_plan');
});

it('refuses with the updated cart when a price or the stock changed (GS3-05)', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch, quantity: 1);
    $customer = Orders::customer();
    $cart = Orders::cart([[$phone, $branch, 2]]);

    $refusal = rescue(fn () => StartCheckout::run($customer, $cart), fn (OrderRefusal $refusal) => $refusal, false);
    expect($refusal->reason)->toBe(OrderRefusalReason::CartChanged)
        ->and($refusal->details['updated_cart'][0])->toMatchArray(['variant' => $phone->public_id, 'available' => 1, 'unit_amount' => 4_500_000]);

    $cart = Orders::cart([[$phone, $branch]]);
    $phone->product->forceFill(['merchant_installment_amount' => 4_000_000])->save();
    $refusal = rescue(fn () => StartCheckout::run($customer, $cart), fn (OrderRefusal $refusal) => $refusal, false);
    expect($refusal->details['updated_cart'][0])->toMatchArray(['unit_amount' => 4_800_000, 'shown_unit_amount' => 4_500_000]);
});

it('re-checks prices at confirmation', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $customer = Orders::customer();
    $checkout = StartCheckout::run($customer, Orders::cart([[$phone, $branch]]));
    $phone->product->forceFill(['merchant_installment_amount' => 4_000_000])->save();

    expect(fn () => ConfirmCheckout::run($customer, $checkout, lastSmsCode($customer->phone->formatE164())))
        ->toThrow(OrderRefusal::class, 'cart_changed');
    expect($checkout->orders()->count())->toBe(0)->and(Orders::stock($phone, $branch)->reserved)->toBe(0);
});

it('re-applies customer visibility at confirmation', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $customer = Orders::customer();
    $checkout = StartCheckout::run($customer, Orders::cart([[$phone, $branch]]));
    $phone->product->forceFill(['hidden_by_tayser_at' => now()])->save();

    expect(fn () => ConfirmCheckout::run($customer, $checkout, lastSmsCode($customer->phone->formatE164())))
        ->toThrow(OrderRefusal::class, 'product_unavailable');
});

it('refuses products customers cannot see and stores that are not selling', function (string $case, OrderRefusalReason $reason): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);

    match ($case) {
        'hidden' => $phone->product->forceFill(['hidden_by_tayser_at' => now()])->save(),
        'archived' => $phone->product->forceFill(['status' => 'archived'])->save(),
        'store_suspended' => $branch->merchant->forceFill(['status' => 'suspended'])->save(),
        'installments_suspended' => $branch->merchant->forceFill(['installment_selling_suspended_at' => now()])->save(),
    };

    expect(fn () => StartCheckout::run(Orders::customer(), Orders::cart([[$phone->fresh(), $branch]])))->toThrow(OrderRefusal::class, $reason->value);
})->with([
    'hidden by Tayser' => ['hidden', OrderRefusalReason::ProductUnavailable],
    'archived' => ['archived', OrderRefusalReason::ProductUnavailable],
    'store suspended' => ['store_suspended', OrderRefusalReason::StoreSuspended], // the store-level reason, no longer the hidden product's
    'installment selling suspended' => ['installments_suspended', OrderRefusalReason::InstallmentSellingSuspended],
]);

it('refuses a plan the store does not offer or outside its installment bounds (R2.5)', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $branch->merchant->forceFill(['offered_plan_months' => [PlanDuration::TwelveMonths]])->save();

    expect(fn () => StartCheckout::run(Orders::customer(), Orders::cart([[$phone, $branch]], plans: [$branch->merchant_id => PlanDuration::SixMonths])))
        ->toThrow(OrderRefusal::class, 'plan_not_offered')
        ->and(fn () => StartCheckout::run(Orders::customer(), Orders::cart([[$phone, $branch]], plans: [])))
        ->toThrow(OrderRefusal::class, 'plan_not_offered');

    $branch->merchant->forceFill(['offered_plan_months' => null, 'max_installment_amount' => 400_000])->save();
    expect(fn () => StartCheckout::run(Orders::customer(), Orders::cart([[$phone->fresh(), $branch], [Orders::headphones($branch), $branch]])))
        ->toThrow(OrderRefusal::class, 'plan_not_offered'); // 375.00 + 32.00 a month is above the store's 400.00 maximum
});

it('refuses invalid carts', function (): void {
    $branch = Orders::branch();
    $second = Orders::branch($branch->merchant);
    $phone = Orders::phone($branch);
    $headphones = Orders::headphones($second);

    expect(fn () => StartCheckout::run(Orders::customer(), Orders::cart([])))->toThrow(OrderRefusal::class, 'cart_empty')
        ->and(fn () => StartCheckout::run(Orders::customer(), Orders::cart([[$phone, $branch, 11]])))->toThrow(OrderRefusal::class, 'quantity_invalid')
        ->and(fn () => StartCheckout::run(Orders::customer(), Orders::cart([[$phone, $branch], [$headphones, $second]])))->toThrow(OrderRefusal::class, 'one_branch_per_store');
});

it('needs a delivery address for delivery', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);

    expect(fn () => StartCheckout::run(Orders::customer(), Orders::cart([[$phone, $branch]], fulfilment: FulfilmentMethod::Delivery)))
        ->toThrow(ValidationException::class);
});

it('refuses blocked, rejected and unregistered customers with the reason', function (Closure $customer, string $reason): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);

    expect(fn () => StartCheckout::run($customer(), Orders::cart([[$phone, $branch]])))->toThrow(OrderRefusal::class, $reason);
})->with([
    'suspended' => [fn (): Customer => Customer::factory()->active()->create(['status' => 'suspended']), 'customer_blocked'],
    'frozen' => [fn (): Customer => Customer::factory()->active()->create(['status' => 'frozen']), 'customer_blocked'],
    'purchase blocked' => [fn (): Customer => Customer::factory()->active()->create(['purchase_blocked_reason' => 'three_failures']), 'customer_blocked'],
    'rejected' => [fn (): Customer => Customer::factory()->rejected()->create(), 'activation_rejected'],
    'registered only' => [fn (): Customer => Customer::factory()->create(), 'activation_required'],
]);

it('consumes an attempt on a wrong code and refuses someone else\'s checkout', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $customer = Orders::customer();
    $checkout = StartCheckout::run($customer, Orders::cart([[$phone, $branch]]));

    expect(fn () => ConfirmCheckout::run($customer, $checkout, '000000'))->toThrow(OtpInvalid::class)
        ->and(fn () => ConfirmCheckout::run(Orders::customer(), $checkout, '000000'))->toThrow(AuthorizationException::class)
        ->and($checkout->refresh()->otpChallenge?->attempts)->toBe(1)
        ->and($checkout->orders()->count())->toBe(0);

    $this->travel(1)->minutes();
    Orders::checkout($customer, Orders::cart([[$phone, $branch]])); // a new start replaces the open one
    expect($checkout->refresh()->status)->toBe(CheckoutStatus::Cancelled);
});

it('keeps the customer\'s capacity check exact at the boundary', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $customer = Orders::customer(salaryAmount: 1_136_364); // 33% = 375,000.12 → 375.000 rounded down

    expect(Orders::checkout($customer, Orders::cart([[$phone, $branch]]))->status)->toBe(CheckoutStatus::Placed)
        ->and(app(CustomerCapacity::class)->available($customer)->equals(Lyd::zero()))->toBeTrue();
});
