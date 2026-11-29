<?php

declare(strict_types=1);

use App\Actions\Orders\ConfirmCheckout;
use App\Actions\Orders\ResendCheckoutCode;
use App\Actions\Orders\StartCheckout;
use App\Actions\Sales\ChooseSaleSessionPlan;
use App\Actions\Sales\ConfirmSaleSession;
use App\Actions\Sales\LinkSaleSessionCustomer;
use App\Actions\Sales\StartSaleSession;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Orders\CheckoutStatus;
use App\Enums\Plans\PlanDuration;
use App\Exceptions\Identity\OtpExpired;
use App\Exceptions\Identity\OtpInvalid;
use App\Exceptions\Identity\OtpResendTooSoon;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Customer;
use App\States\Orders\OrderStatus\Accepted;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->customer = Orders::customer();
    $this->e164 = $this->customer->phone->formatE164();
});

it('keeps the code usable when the placement is refused, and places with it once the cause is gone (L5)', function (): void {
    $checkout = StartCheckout::run($this->customer, Orders::cart([[$this->phone, $this->branch]]));
    $code = lastSmsCode($this->e164);
    Customer::query()->whereKey($this->customer->id)->update(['available_amount' => 300_000]);

    expect(fn () => ConfirmCheckout::run($this->customer, $checkout, $code))->toThrow(OrderRefusal::class, 'over_limit')
        ->and($checkout->refresh()->status)->toBe(CheckoutStatus::AwaitingCustomerCode)
        ->and($checkout->otpChallenge?->consumed_at)->toBeNull()
        ->and($checkout->otpChallenge?->attempts)->toBe(0);

    Customer::query()->whereKey($this->customer->id)->update(['available_amount' => 792_000]);

    expect(ConfirmCheckout::run($this->customer, $checkout, $code)->status)->toBe(CheckoutStatus::Placed)
        ->and($checkout->refresh()->otpChallenge?->consumed_at)->not->toBeNull()
        ->and(fn () => ConfirmCheckout::run($this->customer, $checkout, $code))->toThrow(OrderRefusal::class, 'checkout_not_open');
});

it('still counts wrong codes when the placement would fail (L5)', function (): void {
    $checkout = StartCheckout::run($this->customer, Orders::cart([[$this->phone, $this->branch]]));

    expect(fn () => ConfirmCheckout::run($this->customer, $checkout, '000000'))->toThrow(OtpInvalid::class)
        ->and($checkout->refresh()->otpChallenge?->attempts)->toBe(1);
});

it('texts a new checkout code that replaces the previous one, after the resend wait (L4)', function (): void {
    $checkout = StartCheckout::run($this->customer, Orders::cart([[$this->phone, $this->branch]]));
    $first = lastSmsCode($this->e164);

    expect(fn () => ResendCheckoutCode::run($this->customer, $checkout))->toThrow(OtpResendTooSoon::class)
        ->and(fn () => ResendCheckoutCode::run(Orders::customer(), $checkout))->toThrow(AuthorizationException::class);

    $this->travel(1)->minutes();
    $resent = ResendCheckoutCode::run($this->customer, $checkout);
    $second = lastSmsCode($this->e164);

    expect($resent->otp_challenge_id)->not->toBe($checkout->otp_challenge_id)
        ->and(fn () => ConfirmCheckout::run($this->customer, $resent, $first === $second ? '000000' : $first))->toThrow(OtpInvalid::class)
        ->and(ConfirmCheckout::run($this->customer, $resent->refresh(), $second)->status)->toBe(CheckoutStatus::Placed)
        ->and(fn () => ResendCheckoutCode::run($this->customer, $resent))->toThrow(OrderRefusal::class, 'checkout_not_open');
});

it('keeps an open checkout code valid when an in-store sale texts its own code (L4)', function (): void {
    $checkout = StartCheckout::run($this->customer, Orders::cart([[$this->phone, $this->branch]]));
    $checkoutCode = lastSmsCode($this->e164);
    $seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $session = StartSaleSession::run($seller, $this->branch, [new SaleLine(Orders::headphones($this->branch))]);
    LinkSaleSessionCustomer::run($seller, $session, '0'.substr($this->e164, 4));
    $session = ChooseSaleSessionPlan::run($this->customer, $session->refresh(), PlanDuration::TwelveMonths);

    expect($session->otpChallenge?->purpose)->toBe(OtpPurpose::SaleConfirmation)
        ->and($checkout->refresh()->otpChallenge?->invalidated_at)->toBeNull()
        ->and(ConfirmSaleSession::run($this->customer, $session, lastSmsCode($this->e164))->status)->toBeInstanceOf(Accepted::class)
        ->and(ConfirmCheckout::run($this->customer, $checkout, $checkoutCode)->status)->toBe(CheckoutStatus::Placed);
});

it('refuses a sale confirmation whose code was replaced by a new plan choice (L5)', function (): void {
    $seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $session = StartSaleSession::run($seller, $this->branch, [new SaleLine($this->phone)]);
    LinkSaleSessionCustomer::run($seller, $session, '0'.substr($this->e164, 4));
    ChooseSaleSessionPlan::run($this->customer, $session->refresh(), PlanDuration::TwelveMonths);
    $old = lastSmsCode($this->e164);
    $this->travel(1)->minutes();
    ChooseSaleSessionPlan::run($this->customer, $session->refresh(), PlanDuration::SixMonths);

    expect(fn () => ConfirmSaleSession::run($this->customer, $session->refresh(), $old === lastSmsCode($this->e164) ? '000000' : $old))->toThrow(OtpInvalid::class)
        ->and(ConfirmSaleSession::run($this->customer, $session->refresh(), lastSmsCode($this->e164))->plan_months)->toBe(PlanDuration::SixMonths);
});

it('refuses an expired code without touching the checkout', function (): void {
    $checkout = StartCheckout::run($this->customer, Orders::cart([[$this->phone, $this->branch]]));
    $code = lastSmsCode($this->e164);
    $this->travel(1)->hours();

    expect(fn () => ConfirmCheckout::run($this->customer, $checkout, $code))->toThrow(OtpExpired::class)
        ->and($checkout->refresh()->status)->toBe(CheckoutStatus::AwaitingCustomerCode);
});
