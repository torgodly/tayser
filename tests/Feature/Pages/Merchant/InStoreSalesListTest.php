<?php

declare(strict_types=1);

use App\Actions\Sales\LinkSaleSessionCustomer;
use App\Actions\Sales\SendSalesAwaitingActivation;
use App\Actions\Sales\StartSaleSession;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\MerchantRole;
use App\Enums\Sales\SaleSessionOutcome;
use App\Models\ActivationRequest;
use App\Models\Customer;
use App\Models\SaleSession;
use App\States\Customers\Active;
use App\States\Customers\PendingActivation;
use App\States\Sales\SaleSessionStatus\AwaitingCustomer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch, 20);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
});

function salePhone(Customer $customer): string
{
    return '0'.substr($customer->phone->formatE164(), 4);
}

it('pages the sales list, filters it by period and «الاستلام», and searches it (M04)', function (): void {
    foreach (range(1, 12) as $ignored) {
        StartSaleSession::run($this->seller, $this->branch, [new SaleLine($this->phone)]);
    }
    $old = StartSaleSession::run($this->seller, $this->branch, [new SaleLine($this->phone)]);
    SaleSession::query()->whereKey($old->id)->update(['created_at' => now()->subDays(3)]);

    $this->actingAs($this->seller)->get(route('merchant.sales.new'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('sessions.meta.total', 12)
            ->where('sessions.meta.last_page', 2)
            ->has('sessions.data', 10)
            ->where('counts.today', 12));

    $this->get(route('merchant.sales.new', ['page' => 2]))
        ->assertInertia(fn (Assert $page): Assert => $page->has('sessions.data', 2)->where('filters.page', '2'));

    $this->get(route('merchant.sales.new', ['from' => now()->subDays(5)->toDateString(), 'to' => now()->toDateString()]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('sessions.meta.total', 13));

    $this->get(route('merchant.sales.new', ['pickup' => 'handed_over']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('sessions.meta.total', 0));

    $this->get(route('merchant.sales.new', ['search' => $old->limitIncreaseReference(), 'from' => now()->subDays(5)->toDateString(), 'to' => now()->toDateString()]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('sessions.meta.total', 1)
            ->where('sessions.data.0.public_id', $old->public_id));
});

it('names a customer waiting for activation, with the day of the bank\'s review (M10)', function (): void {
    $customer = Orders::customer();
    Customer::query()->whereKey($customer->id)->update(['status' => PendingActivation::$name]);
    ActivationRequest::factory()->for($customer)->create(['created_at' => now()->subDay(), 'due_at' => now()->addDays(2)]);
    $session = StartSaleSession::run($this->seller, $this->branch, [new SaleLine($this->phone)]);

    LinkSaleSessionCustomer::run($this->seller, $session, salePhone($customer));

    expect($session->refresh()->outcome)->toBe(SaleSessionOutcome::PendingActivation)
        ->and($session->customer_id)->toBe($customer->id);

    $this->actingAs($this->seller)->get(route('merchant.sales.new', ['session' => $session->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('current.customer.name', $customer->shopperDisplayName())
            ->where('current.customer.first_name', explode(' ', $customer->shopperDisplayName())[0])
            ->where('current.activation', ['day' => 2, 'of' => 3]));
});

it('sends the saved cart once the bank activates the customer, and only then (M10)', function (): void {
    $customer = Orders::customer();
    Customer::query()->whereKey($customer->id)->update(['status' => PendingActivation::$name]);
    $session = StartSaleSession::run($this->seller, $this->branch, [new SaleLine($this->phone)]);
    LinkSaleSessionCustomer::run($this->seller, $session, salePhone($customer));

    expect(SendSalesAwaitingActivation::run())->toBe(0);

    Customer::query()->whereKey($customer->id)->update(['status' => Active::$name]);
    $this->artisan('sales:send-awaiting-activation')->assertSuccessful();

    expect($session->refresh()->status)->toBeInstanceOf(AwaitingCustomer::class)
        ->and($session->outcome)->toBe(SaleSessionOutcome::WithinLimit)
        ->and($session->confirm_by)->not->toBeNull()
        ->and(SendSalesAwaitingActivation::run())->toBe(0);
});

it('gives the cart\'s products their photo through the staff image route (M05)', function (): void {
    $product = $this->phone->product;
    $media = $product->addMedia(UploadedFile::fake()->image('a55.jpg', 40, 40))->toMediaCollection('images');

    $this->actingAs($this->seller)->get(route('merchant.sales.new', ['q' => 'Galaxy']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->reloadOnly('catalog', fn (Assert $reload): Assert => $reload
                ->where('catalog.0.image', route('merchant.products.images.show', [$product, $media->uuid], false))));

    $this->get(route('merchant.products.images.show', [$product, $media->uuid]))->assertOk();
});
