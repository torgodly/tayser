<?php

declare(strict_types=1);

use App\Actions\Orders\PlaceCheckoutOrders;
use App\Actions\Orders\PlaceCheckoutsAwaitingActivation;
use App\Contracts\Customers\CustomerCapacity;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Orders\CheckoutStatus;
use App\Enums\Orders\PaymentType;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\CapacityHold;
use App\Models\Category;
use App\Models\Checkout;
use App\Models\Customer;
use App\States\Customers\Active;
use App\States\Customers\Rejected;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Catalog;
use Tests\Support\Orders;

beforeEach(fn () => Notification::fake());

it('sells in cash only while the switch is on for the store and the category allows it (GS3-04)', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $customer = Orders::customer();

    expect(fn () => Orders::checkout($customer, Orders::cart([[$phone, $branch]], PaymentType::Cash)))->toThrow(OrderRefusal::class, 'cash_not_available');

    Catalog::cash(CashPurchaseMode::SelectedMerchants);
    expect(fn () => Orders::checkout($customer, Orders::cart([[$phone, $branch]], PaymentType::Cash)))->toThrow(OrderRefusal::class, 'cash_not_available');

    $branch->merchant->forceFill(['is_cash_enabled' => true])->save();
    $order = Orders::checkout($customer, Orders::cart([[$phone->fresh(), $branch]], PaymentType::Cash))->orders()->sole();

    expect($order->payment_type)->toBe(PaymentType::Cash)
        ->and($order->total_amount)->toBe(3_960_000)
        ->and($order->plan_months)->toBeNull()
        ->and($order->schedule)->toBeNull()
        ->and($order->merchant_total_amount)->toBe(3_600_000)
        ->and(CapacityHold::query()->count())->toBe(0)
        ->and(app(CustomerCapacity::class)->available($customer)->dirham())->toBe(792_000);
});

it('refuses cash for a category that does not allow it', function (): void {
    Catalog::cash(CashPurchaseMode::All);
    $branch = Orders::branch();
    $phone = Orders::phone($branch, category: Category::factory()->installmentOnly()->create());

    expect(fn () => Orders::checkout(Orders::customer(), Orders::cart([[$phone, $branch]], PaymentType::Cash)))
        ->toThrow(OrderRefusal::class, 'cash_not_available');
});

it('lets a customer under bank review buy in cash without waiting', function (): void {
    Catalog::cash(CashPurchaseMode::All);
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $customer = Customer::factory()->pendingActivation()->create();

    expect(Orders::checkout($customer, Orders::cart([[$phone, $branch]], PaymentType::Cash))->status)->toBe(CheckoutStatus::Placed);
});

it('keeps an installment checkout of a customer under review until the bank activates them (GS3-06)', function (): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $customer = Customer::factory()->pendingActivation()->create();

    $checkout = Orders::checkout($customer, Orders::cart([[$phone, $branch]]));

    expect($checkout->status)->toBe(CheckoutStatus::AwaitingActivation)
        ->and($checkout->orders()->count())->toBe(0)
        ->and(Orders::stock($phone, $branch)->reserved)->toBe(0)
        ->and(sms()->lastMessageTo($customer->phone->formatE164()))->toContain('أول ما يفعّل');

    expect(PlaceCheckoutsAwaitingActivation::run())->toBe(0);

    $customer->forceFill(['bank_salary_amount' => 2_400_000, 'available_amount' => 792_000, 'status' => Active::class])->save();

    expect(PlaceCheckoutsAwaitingActivation::run())->toBe(1)
        ->and($checkout->refresh()->status)->toBe(CheckoutStatus::Placed)
        ->and($checkout->orders()->count())->toBe(1)
        ->and(Orders::stock($phone, $branch)->reserved)->toBe(1)
        ->and(PlaceCheckoutsAwaitingActivation::run())->toBe(0);
});

it('cancels a waiting checkout the bank rejected or that no longer fits, and tells the customer', function (string $outcome): void {
    $branch = Orders::branch();
    $phone = Orders::phone($branch);
    $customer = Customer::factory()->pendingActivation()->create();
    $checkout = Orders::checkout($customer, Orders::cart([[$phone, $branch]]));

    $customer->forceFill($outcome === 'rejected'
        ? ['status' => Rejected::class]
        : ['status' => Active::class, 'bank_salary_amount' => 900_000, 'available_amount' => 297_000])->save();

    expect(PlaceCheckoutsAwaitingActivation::run())->toBe(1)
        ->and($checkout->refresh()->status)->toBe(CheckoutStatus::Cancelled)
        ->and($checkout->orders()->count())->toBe(0)
        ->and(sms()->lastMessageTo($customer->phone->formatE164()))->toContain('راجع سلتك');
})->with(['rejected', 'over limit']);

it('settles every waiting checkout on its own: retries a deadlock, leaves a failure waiting and cancels the rest (L2)', function (): void {
    $branch = Orders::branch();
    $headphones = Orders::headphones($branch);
    [$retried, $failing, $rejected] = array_map(
        fn (): Checkout => Orders::checkout(Customer::factory()->pendingActivation()->create(), Orders::cart([[$headphones, $branch]])),
        range(1, 3),
    );
    Customer::query()->whereKey([$retried->customer_id, $failing->customer_id])
        ->update(['bank_salary_amount' => 2_400_000, 'available_amount' => 792_000, 'status' => Active::$name]);
    Customer::query()->whereKey($rejected->customer_id)->update(['status' => Rejected::$name]);
    $real = app(PlaceCheckoutOrders::class);
    $deadlocked = false;
    PlaceCheckoutOrders::partialMock()->shouldReceive('handle')->andReturnUsing(function (Checkout $checkout) use ($real, $retried, $failing, &$deadlocked) {
        if ($checkout->is($retried) && ! $deadlocked) {
            $deadlocked = true;

            throw new QueryException('pgsql', 'insert into orders', [], new PDOException('SQLSTATE[40P01]: deadlock detected'));
        }

        return $checkout->is($failing) ? throw new RuntimeException('bank file unavailable') : $real->handle($checkout);
    });

    expect(PlaceCheckoutsAwaitingActivation::run())->toBe(2)
        ->and($retried->refresh()->status)->toBe(CheckoutStatus::Placed)
        ->and($failing->refresh()->status)->toBe(CheckoutStatus::AwaitingActivation)
        ->and($rejected->refresh()->status)->toBe(CheckoutStatus::Cancelled)
        ->and(Orders::stock($headphones, $branch)->reserved)->toBe(1);
});
