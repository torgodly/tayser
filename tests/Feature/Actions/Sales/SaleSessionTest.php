<?php

declare(strict_types=1);

use App\Actions\Sales\CancelSaleSession;
use App\Actions\Sales\ChooseSaleSessionPlan;
use App\Actions\Sales\ClaimSaleSession;
use App\Actions\Sales\ConfirmSaleSession;
use App\Actions\Sales\ExpireSaleSessions;
use App\Actions\Sales\IssueSaleSessionLinkCode;
use App\Actions\Sales\LinkSaleSessionCustomer;
use App\Actions\Sales\ListTodaySaleSessions;
use App\Actions\Sales\RejectSaleSession;
use App\Actions\Sales\StartSaleSession;
use App\Actions\Sales\UpdateSaleSessionCart;
use App\Contracts\Orders\LimitIncreaseOffers;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderNotice;
use App\Enums\Orders\OrderSource;
use App\Enums\Plans\PlanDuration;
use App\Enums\Sales\SaleSessionOutcome;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\SaleSession;
use App\Notifications\Orders\OrderNotification;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Sales\SaleSessionStatus\AwaitingCustomer;
use App\States\Sales\SaleSessionStatus\Cancelled;
use App\States\Sales\SaleSessionStatus\Cart;
use App\States\Sales\SaleSessionStatus\Confirmed;
use App\States\Sales\SaleSessionStatus\Expired;
use App\States\Sales\SaleSessionStatus\RejectedByCustomer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->session = StartSaleSession::run($this->seller, $this->branch, [new SaleLine($this->phone)]);
});

it('keeps the two timers apart: the link code is valid 10 minutes, the customer has 30 to confirm (MW-1.2 4113:18474, 4132:41696)', function (): void {
    $customer = Orders::customer();
    $this->freezeTime();

    $code = IssueSaleSessionLinkCode::run($this->seller, $this->session);
    expect((int) round(now()->diffInSeconds($this->session->refresh()->link_code_expires_at) / 60))->toBe(SaleSession::LINK_CODE_MINUTES)->toBe(10);

    $this->travel(11)->minutes();
    expect(fn () => ClaimSaleSession::run($customer, $code))->toThrow(OrderRefusal::class, 'link_code_invalid');

    $code = IssueSaleSessionLinkCode::run($this->seller, $this->session);
    $this->travel(9)->minutes();
    ClaimSaleSession::run($customer, $code);
    expect((int) round(now()->diffInSeconds($this->session->refresh()->confirm_by) / 60))->toBe(SaleSession::CONFIRM_MINUTES)->toBe(30);

    $this->travel(29)->minutes();
    ExpireSaleSessions::run();
    expect($this->session->refresh()->status)->toBeInstanceOf(AwaitingCustomer::class);

    $this->travel(2)->minutes();
    ExpireSaleSessions::run();
    expect($this->session->refresh()->status)->toBeInstanceOf(Expired::class);
});

it('sends the cart to an active customer within their limit, who confirms into an accepted in-store order (GS4-01)', function (): void {
    $customer = Orders::customer();

    $check = LinkSaleSessionCustomer::run($this->seller, $this->session, '0'.substr($customer->phone->formatE164(), 4));

    expect($check->outcome)->toBe(SaleSessionOutcome::WithinLimit)
        ->and($check->toArray())->toMatchArray(['plan_months' => 12, 'monthly_amount' => 375_000, 'difference_amount' => null])
        ->and($this->session->refresh()->status)->toBeInstanceOf(AwaitingCustomer::class)
        ->and($this->session->confirm_by)->not->toBeNull()
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(0);

    ChooseSaleSessionPlan::run($customer, $this->session, PlanDuration::SixMonths);
    $order = ConfirmSaleSession::run($customer, $this->session->refresh(), lastSmsCode($customer->phone->formatE164()));

    expect($order->source)->toBe(OrderSource::InStore)
        ->and($order->status)->toBeInstanceOf(Accepted::class)
        ->and($order->monthly_amount)->toBe(750_000)
        ->and($order->sale_session_id)->toBe($this->session->id)
        ->and($this->session->refresh()->status)->toBeInstanceOf(Confirmed::class)
        ->and(Orders::stock($this->phone, $this->branch)->reserved)->toBe(1);
    Notification::assertSentTo($this->seller, OrderNotification::class, fn (OrderNotification $n): bool => $n->notice === OrderNotice::SaleConfirmed);
});

it('links by a 10-minute code the customer scans', function (): void {
    $customer = Orders::customer();
    $code = IssueSaleSessionLinkCode::run($this->seller, $this->session);

    expect(fn () => ClaimSaleSession::run($customer, 'WRONG123'))->toThrow(OrderRefusal::class, 'link_code_invalid');

    $this->travel(11)->minutes();
    expect(fn () => ClaimSaleSession::run($customer, $code))->toThrow(OrderRefusal::class, 'link_code_invalid');

    $code = IssueSaleSessionLinkCode::run($this->seller, $this->session);
    expect(ClaimSaleSession::run($customer, strtolower($code))->sentToCustomer())->toBeTrue()
        ->and($this->session->refresh()->customer_id)->toBe($customer->id)
        ->and($this->session->link_code_hash)->toBeNull();
});

it('gives the seller a reason and advice for each customer who cannot buy (GS4-03)', function (Closure $customer, SaleSessionOutcome $outcome): void {
    $buyer = $customer();
    $check = LinkSaleSessionCustomer::run($this->seller, $this->session, $buyer->phone->formatE164());

    expect($check->outcome)->toBe($outcome)
        ->and($check->toArray()['advice'])->not->toBe('')
        ->and($this->session->refresh()->status)->toBeInstanceOf(Cart::class);
})->with([
    'pending activation' => [fn (): Customer => Customer::factory()->pendingActivation()->create(), SaleSessionOutcome::PendingActivation],
    'rejected' => [fn (): Customer => Customer::factory()->rejected()->create(), SaleSessionOutcome::CustomerRejected],
    'suspended' => [fn (): Customer => Customer::factory()->active()->create(['status' => 'suspended']), SaleSessionOutcome::CustomerBlocked],
]);

it('texts a sign-up link to a number without an account and reserves nothing', function (): void {
    $check = LinkSaleSessionCustomer::run($this->seller, $this->session, '0925559999');

    expect($check->outcome)->toBe(SaleSessionOutcome::NotRegistered)
        ->and(sms()->lastMessageTo('+218925559999'))->toContain('سجّل')
        ->and($this->session->refresh()->outcome)->toBe(SaleSessionOutcome::NotRegistered);
});

it('shows only the monthly difference when over the limit, with the limit-increase flag (GS4-04 hook)', function (): void {
    $customer = Orders::customer(salaryAmount: 1_000_000); // 330.00 a month

    $check = LinkSaleSessionCustomer::run($this->seller, $this->session, $customer->phone->formatE164());

    expect($check->outcome)->toBe(SaleSessionOutcome::OverLimit)
        ->and($check->difference?->dirham())->toBe(45_000)
        ->and($check->canRequestLimitIncrease)->toBeTrue()
        ->and($check->toArray())->not->toHaveKey('available_amount');

    app()->instance(LimitIncreaseOffers::class, new class implements LimitIncreaseOffers
    {
        public function canRequestFor(Merchant $merchant, Customer $customer): bool
        {
            return false;
        }
    });
    expect(LinkSaleSessionCustomer::run($this->seller, $this->session, $customer->phone->formatE164())->canRequestLimitIncrease)->toBeFalse();
});

it('lets the customer decline, after which the seller edits and resends', function (): void {
    $customer = Orders::customer();
    LinkSaleSessionCustomer::run($this->seller, $this->session, $customer->phone->formatE164());

    RejectSaleSession::run($customer, $this->session);
    expect($this->session->refresh()->status)->toBeInstanceOf(RejectedByCustomer::class);
    Notification::assertSentTo($this->seller, OrderNotification::class, fn (OrderNotification $n): bool => $n->notice === OrderNotice::SaleRejected);

    $edited = UpdateSaleSessionCart::run($this->seller, $this->session, [new SaleLine(Orders::headphones($this->branch), 2)]);
    expect($edited->status)->toBeInstanceOf(Cart::class)
        ->and($edited->cartTotalAmount())->toBe(768_000)
        ->and($edited->customer_id)->toBeNull();
});

it('cancels before the customer confirms and tells the customer', function (): void {
    $customer = Orders::customer();
    LinkSaleSessionCustomer::run($this->seller, $this->session, $customer->phone->formatE164());

    expect(CancelSaleSession::run($this->seller, $this->session)->status)->toBeInstanceOf(Cancelled::class)
        ->and(sms()->lastMessageTo($customer->phone->formatE164()))->toContain('ألغى')
        ->and(fn () => CancelSaleSession::run($this->seller, $this->session))->toThrow(OrderRefusal::class, 'session_not_open')
        ->and(fn () => ChooseSaleSessionPlan::run($customer, $this->session, PlanDuration::TwelveMonths))->toThrow(OrderRefusal::class, 'session_not_open');
});

it('expires after 30 minutes without confirmation', function (): void {
    $customer = Orders::customer();
    LinkSaleSessionCustomer::run($this->seller, $this->session, $customer->phone->formatE164());

    $this->travel(29)->minutes();
    expect(ExpireSaleSessions::run())->toBe(0);
    $this->travel(2)->minutes();

    expect(ExpireSaleSessions::run())->toBe(1)
        ->and(ExpireSaleSessions::run())->toBe(0)
        ->and($this->session->refresh()->status)->toBeInstanceOf(Expired::class)
        ->and(fn () => ChooseSaleSessionPlan::run($customer, $this->session, PlanDuration::TwelveMonths))->toThrow(OrderRefusal::class, 'session_not_open');
});

it('lists today\'s sessions with their KPIs, for the seller\'s branch only', function (): void {
    $other = staffMember(MerchantRole::Seller, branch: Orders::branch($this->branch->merchant));
    StartSaleSession::run($other, $other->branch, [new SaleLine(Orders::headphones($other->branch))]);

    $mine = ListTodaySaleSessions::run($this->seller, $this->branch->merchant);
    $all = ListTodaySaleSessions::run(staffMember(MerchantRole::Owner, $this->branch->merchant), $this->branch->merchant);

    expect($mine['counts'])->toBe(['today' => 1, 'confirmed' => 0, 'awaiting_customer' => 0, 'expired' => 0, 'open' => 1])
        ->and($all['counts']['today'])->toBe(2);
});

it('refuses staff of another branch or store, someone else\'s session, and foreign products', function (): void {
    $otherSeller = staffMember(MerchantRole::Seller, branch: Orders::branch($this->branch->merchant));
    $customer = Orders::customer();

    expect(fn () => LinkSaleSessionCustomer::run($otherSeller, $this->session, $customer->phone->formatE164()))
        ->toThrow(fn (AuthorizationException $e) => expect($e->status())->toBe(404))
        ->and(fn () => StartSaleSession::run(staffMember(MerchantRole::Owner), $this->branch, [new SaleLine($this->phone)]))->toThrow(AuthorizationException::class)
        ->and(fn () => StartSaleSession::run($this->seller, $this->branch, [new SaleLine(Orders::phone(Orders::branch()))]))->toThrow(OrderRefusal::class, 'product_unavailable')
        ->and(fn () => RejectSaleSession::run($customer, $this->session))->toThrow(AuthorizationException::class);
});
