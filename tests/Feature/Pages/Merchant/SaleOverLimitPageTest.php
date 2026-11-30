<?php

declare(strict_types=1);

use App\Actions\Sales\LinkSaleSessionCustomer;
use App\Actions\Sales\StartSaleSession;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\MerchantRole;
use App\Models\LimitIncreaseRequest;
use App\Models\SaleSession;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->customer = Orders::customer(salaryAmount: 600_000);
    $this->session = StartSaleSession::run($this->seller, $this->branch, [new SaleLine(Orders::phone($this->branch))]);
    $this->check = LinkSaleSessionCustomer::run($this->seller, $this->session, $this->customer->phone->formatE164());
});

it('shows the monthly difference of a sale linked elsewhere (no check kept in the session), with the limit request', function (): void {
    $this->actingAs($this->seller)->get(route('merchant.sales.new', ['session' => $this->session->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('current.outcome', 'over_limit')
            ->where('current.check.difference_amount', $this->check->difference?->dirham())
            ->where('current.check.can_request_limit_increase', true)
            ->where('current.check', fn ($check): bool => ! $check->has('available_amount')));
});

it('requests a limit increase for the sale\'s difference with the sale as its source, then offers it no more', function (): void {
    $this->actingAs($this->seller)->post(route('merchant.sales.limit-increase.store', $this->session))
        ->assertRedirect(route('merchant.sales.new', ['session' => $this->session->public_id]))
        ->assertSessionHas('status', 'limit_increase_requested');

    $request = LimitIncreaseRequest::query()->sole();

    expect($request->source_id)->toBe($this->session->id)
        ->and($request->customer_id)->toBe($this->customer->id)
        ->and($request->requested_amount)->toBeGreaterThanOrEqual($this->check->difference?->dirham() ?? 0)
        ->and($request->requested_amount % 10)->toBe(0);

    $this->get(route('merchant.sales.new', ['session' => $this->session->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('current.check.can_request_limit_increase', false));
});

it('shows the LimitIncrease refusal as the seller\'s error when a request is already open', function (): void {
    $this->actingAs($this->seller)->post(route('merchant.sales.limit-increase.store', $this->session));

    $this->from(route('merchant.sales.new', ['session' => $this->session->public_id]))
        ->post(route('merchant.sales.limit-increase.store', $this->session))
        ->assertSessionHasErrors('limit_increase');

    expect(LimitIncreaseRequest::query()->count())->toBe(1);
});

it('refuses a sale that is not over the limit, and another branch\'s sale is not found', function (): void {
    $within = StartSaleSession::run($this->seller, $this->branch, [new SaleLine(Orders::headphones($this->branch))]);
    $other = Orders::branch();
    $stranger = staffMember(MerchantRole::Seller, branch: $other);

    $this->actingAs($this->seller)->post(route('merchant.sales.limit-increase.store', $within))->assertSessionHasErrors();
    $this->actingAs($stranger)->post(route('merchant.sales.limit-increase.store', $this->session))->assertNotFound();

    expect(LimitIncreaseRequest::query()->count())->toBe(0)
        ->and(SaleSession::query()->whereKey($within->id)->sole()->outcome)->toBeNull();
});
