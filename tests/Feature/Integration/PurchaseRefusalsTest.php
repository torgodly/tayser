<?php

declare(strict_types=1);

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\StartCheckout;
use App\Actions\Sales\StartSaleSession;
use App\Data\Sales\SaleLine;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Orders\PaymentType;
use App\Enums\Organizations\MerchantStatus;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Merchant;
use App\States\Customers\Frozen;
use App\States\Orders\OrderStatus\OnHold;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Catalog;
use Tests\Support\Orders;

/**
 * Integration of the two store suspensions (onboarding's merchant suspension, billing's
 * installment-selling suspension) and the customer's standing with checkout, the in-store sale
 * and acceptance: each refuses with its own reason.
 */
beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->customer = Orders::customer();
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->refused = fn (OrderRefusalReason $reason, array $details = []) => function (OrderRefusal $refusal) use ($reason, $details): void {
        expect($refusal->reason)->toBe($reason)->and(array_intersect_key($refusal->details, $details))->toBe($details);
    };
});

dataset('store suspensions', [
    'suspended by Tayser (onboarding)' => [fn (Merchant $merchant) => $merchant->forceFill(['status' => MerchantStatus::Suspended, 'suspended_at' => now()])->save(), OrderRefusalReason::StoreSuspended, OrderHoldReason::StoreSuspended],
    'installment selling suspended (billing)' => [fn (Merchant $merchant) => $merchant->forceFill(['installment_selling_suspended_at' => now()])->save(), OrderRefusalReason::InstallmentSellingSuspended, OrderHoldReason::InstallmentSellingSuspended],
]);

it('refuses an installment checkout with the store\'s suspension reason', function (Closure $suspend, OrderRefusalReason $reason): void {
    $suspend($this->branch->merchant);

    expect(fn () => StartCheckout::run($this->customer, Orders::cart([[$this->phone->fresh(), $this->branch]])))
        ->toThrow(($this->refused)($reason, ['store' => 'الريادة للإلكترونيات']));
})->with('store suspensions');

it('refuses an in-store sale with the store\'s suspension reason', function (Closure $suspend, OrderRefusalReason $reason): void {
    $suspend($this->branch->merchant);

    expect(fn () => StartSaleSession::run($this->seller, $this->branch->fresh(), [new SaleLine($this->phone->fresh())]))
        ->toThrow(($this->refused)($reason));
})->with('store suspensions');

it('holds a waiting order at acceptance with the store\'s suspension reason', function (Closure $suspend, OrderRefusalReason $reason, OrderHoldReason $hold): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);
    $suspend($this->branch->merchant);

    expect(fn () => AcceptOrder::run($this->owner, $order))->toThrow(($this->refused)(OrderRefusalReason::OrderOnHold))
        ->and($order->refresh()->status)->toBeInstanceOf(OnHold::class)
        ->and($order->hold_reason)->toBe($hold);
})->with('store suspensions');

it('keeps cash sales open while only installment selling is suspended', function (): void {
    Catalog::cash(CashPurchaseMode::All);
    $this->branch->merchant->forceFill(['installment_selling_suspended_at' => now()])->save();

    $checkout = StartCheckout::run($this->customer, Orders::cart([[$this->phone->fresh(), $this->branch]], PaymentType::Cash));

    expect($checkout->exists)->toBeTrue();
});

dataset('customer standings', [
    'frozen by Tayser risk' => [fn ($customer) => $customer->forceFill(['status' => Frozen::class, 'status_before_freeze' => 'active'])->save(), 'frozen'],
    'flagged after three failures' => [fn ($customer) => $customer->forceFill(['purchase_blocked_reason' => 'three_failures'])->save(), 'three_failures'],
    'salary moved to another bank' => [fn ($customer) => $customer->forceFill(['salary_transferred_at' => now()])->save(), 'salary_transferred'],
]);

it('refuses installment purchases with the customer\'s own reason', function (Closure $block, string $reason): void {
    $block($this->customer);

    expect(fn () => StartCheckout::run($this->customer->fresh(), Orders::cart([[$this->phone, $this->branch]])))
        ->toThrow(($this->refused)(OrderRefusalReason::CustomerBlocked, ['blocked_reason' => $reason]))
        ->and($this->customer->fresh()->canPurchase())->toBeFalse();
})->with('customer standings');

it('still sells for cash to a customer whose salary moved or who was flagged, but not to a frozen one', function (): void {
    Catalog::cash(CashPurchaseMode::All);
    $this->customer->forceFill(['salary_transferred_at' => now(), 'purchase_blocked_reason' => 'three_failures'])->save();

    expect(StartCheckout::run($this->customer->fresh(), Orders::cart([[$this->phone, $this->branch]], PaymentType::Cash))->exists)->toBeTrue();

    $this->customer->forceFill(['status' => Frozen::class, 'status_before_freeze' => 'active'])->save();
    expect(fn () => StartCheckout::run($this->customer->fresh(), Orders::cart([[$this->phone, $this->branch]], PaymentType::Cash)))
        ->toThrow(($this->refused)(OrderRefusalReason::CustomerBlocked, ['blocked_reason' => 'frozen']));
});
