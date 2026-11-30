<?php

declare(strict_types=1);

use App\Actions\Sales\StartSaleSession;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Models\Branch;
use App\Models\SaleSession;
use App\States\Sales\SaleSessionStatus\AwaitingCustomer;
use App\States\Sales\SaleSessionStatus\Cancelled;
use App\States\Sales\SaleSessionStatus\Expired;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
});

function localNumber(string $e164): string
{
    return '0'.substr($e164, 4);
}

it('shows today\'s sales at the seller\'s branch with the KPIs, and searches the cart on demand', function (): void {
    StartSaleSession::run($this->seller, $this->branch, [new SaleLine($this->phone)]);

    $this->actingAs($this->seller)->get(route('merchant.sales.new'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/sales')
            ->where('branch.name', $this->branch->name)
            ->where('counts.today', 1)
            ->where('sessions.meta', ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 1])
            ->has('sessions.data.0', fn (Assert $row): Assert => $row
                ->hasAll(['public_id', 'reference', 'status', 'outcome', 'customer', 'items', 'amount', 'confirm_by', 'created_at', 'order'])
                ->where('status', 'cart')
                ->where('amount', 4_500_000))
            ->where('current', null)
            ->missing('catalog')
            ->reloadOnly('catalog', fn (Assert $reload): Assert => $reload->where('catalog', [])));

    $this->actingAs($this->seller)->get(route('merchant.sales.new', ['q' => 'Galaxy']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->reloadOnly('catalog', fn (Assert $reload): Assert => $reload
                ->where('catalog.0.public_id', $this->phone->public_id)
                ->where('catalog.0.unit_amount', 4_500_000)
                ->where('catalog.0.available', 5)));
});

it('starts a sale, shows its QR link code, and links a customer within the limit who is then awaited', function (): void {
    $customer = Orders::customer();

    $this->actingAs($this->seller)->post(route('merchant.sales.store'), ['lines' => [['variant' => $this->phone->public_id, 'quantity' => 1]]])
        ->assertRedirect();
    $session = SaleSession::query()->sole();

    $this->post(route('merchant.sales.link-code.store', $session))->assertRedirect();
    $this->get(route('merchant.sales.new', ['session' => $session->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('current.public_id', $session->public_id)
            ->where('current.lines.0.variant', $this->phone->public_id)
            ->where('current.link_code.code', fn (string $code): bool => strlen($code) === 8)
            ->where('current.link_code.qr', fn (string $qr): bool => str_starts_with($qr, 'data:image/svg+xml;base64,')));

    $this->post(route('merchant.sales.link.store', $session), ['phone' => localNumber($customer->phone->formatE164())])->assertRedirect();

    expect($session->refresh()->status)->toBeInstanceOf(AwaitingCustomer::class);
    $this->get(route('merchant.sales.new', ['session' => $session->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('current.status', 'awaiting_customer')
            ->where('current.link_code', null)
            ->where('current.customer.name', $customer->shopperDisplayName())
            ->where('current.check', ['plan_months' => 12, 'monthly_amount' => 375_000, 'difference_amount' => null, 'can_request_limit_increase' => false]));
});

it('shows only the monthly difference over the limit, never the customer\'s available amount', function (): void {
    $customer = Orders::customer(salaryAmount: 600_000);
    $session = StartSaleSession::run($this->seller, $this->branch, [new SaleLine($this->phone)]);

    $this->actingAs($this->seller)->post(route('merchant.sales.link.store', $session), ['phone' => localNumber($customer->phone->formatE164())]);

    $this->get(route('merchant.sales.new', ['session' => $session->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('current.outcome', 'over_limit')
            ->where('current.check.difference_amount', fn (int $difference): bool => $difference > 0)
            ->where('current.check', fn ($check): bool => ! $check->has('available_amount')));
});

it('records a number without an account as not registered', function (): void {
    $session = StartSaleSession::run($this->seller, $this->branch, [new SaleLine($this->phone)]);

    $this->actingAs($this->seller)->post(route('merchant.sales.link.store', $session), ['phone' => '0925559999'])->assertRedirect();

    $this->get(route('merchant.sales.new', ['session' => $session->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('current.outcome', 'not_registered')
            ->where('current.customer', ['name' => null, 'first_name' => null, 'gender' => null, 'phone' => '092 ••• 9999']));
});

it('updates the cart, cancels a sale and sends an expired one again', function (): void {
    $customer = Orders::customer();
    $session = StartSaleSession::run($this->seller, $this->branch, [new SaleLine($this->phone)]);

    $this->actingAs($this->seller)->put(route('merchant.sales.cart.update', $session), ['lines' => [['variant' => $this->phone->public_id, 'quantity' => 2]]])->assertRedirect();
    expect($session->refresh()->cart[0]['quantity'])->toBe(2);

    $this->post(route('merchant.sales.cancellation.store', $session))->assertRedirect(route('merchant.sales.new'));
    expect($session->refresh()->status)->toBeInstanceOf(Cancelled::class);

    $expired = StartSaleSession::run($this->seller, $this->branch, [new SaleLine($this->phone)]);
    $expired->forceFill(['customer_phone' => $customer->phone->formatE164()]);
    $expired->status->transitionTo(AwaitingCustomer::class);
    $expired->refresh()->status->transitionTo(Expired::class);

    $this->post(route('merchant.sales.resend.store', $expired))->assertRedirect();
    expect(SaleSession::query()->latest('id')->first()?->status)->toBeInstanceOf(AwaitingCustomer::class);
});

it('refuses invalid carts, another branch\'s sale and other portals', function (): void {
    $this->actingAs($this->seller)->post(route('merchant.sales.store'), ['lines' => []])->assertSessionHasErrors('lines');
    $this->post(route('merchant.sales.store'), ['lines' => [['variant' => Orders::phone(Orders::branch())->public_id, 'quantity' => 1]]])->assertNotFound();

    $elsewhere = Branch::factory()->for($this->branch->merchant)->create();
    $theirs = StartSaleSession::run(staffMember(MerchantRole::Seller, branch: $elsewhere), $elsewhere, [new SaleLine(Orders::headphones($elsewhere))]);
    $this->get(route('merchant.sales.new', ['session' => $theirs->public_id]))->assertNotFound();
    $this->post(route('merchant.sales.cancellation.store', $theirs))->assertNotFound();

    $this->actingAs(staffMember(BankRole::Manager))->get(route('merchant.sales.new'))->assertForbidden();
});
